<?php

namespace Frnkln\Plugins\Hooks;

use Illuminate\Support\Facades\Log;

class HookManager
{
    /**
     * Registered actions: [hook_name => [[priority, callback], ...]]
     */
    protected array $actions = [];

    /**
     * Registered filters: [hook_name => [[priority, callback], ...]]
     */
    protected array $filters = [];

    /**
     * Registered UI slot handlers: [slot_name => [[priority, handler], ...]]
     *
     * @var array<string, array<int, array{handler: callable|string, priority: int}>>
     */
    protected array $slots = [];

    /**
     * Register an action listener.
     */
    public function addAction(string $hook, callable $callback, int $priority = 20): void
    {
        $this->actions[$hook][] = [
            'priority' => $priority,
            'callback' => $callback,
        ];
    }

    /**
     * Alias for action().
     */
    public function doAction(string $hook, mixed ...$args): void
    {
        $this->action($hook, ...$args);
    }

    /**
     * Register a filter listener.
     */
    public function addFilter(string $hook, callable $callback, int $priority = 20): void
    {
        $this->filters[$hook][] = [
            'priority' => $priority,
            'callback' => $callback,
        ];
    }

    /**
     * Alias for filter().
     */
    public function applyFilter(string $hook, mixed $value, mixed ...$args): mixed
    {
        return $this->filter($hook, $value, ...$args);
    }

    /**
     * Register a callback or view for a UI slot.
     */
    public function register(string $slot, callable|string $handler, int $priority = 10): void
    {
        $this->slots[$slot][] = [
            'handler' => $handler,
            'priority' => $priority,
        ];

        usort($this->slots[$slot], fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);
    }

    /**
     * Render all handlers for a given UI slot.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $slot, array $data = []): string
    {
        $output = '';

        if (! empty($this->slots[$slot])) {
            foreach ($this->slots[$slot] as $hook) {
                $handler = $hook['handler'];
                $viewSnapshot = $this->snapshotViewFactoryState();

                try {
                    if (is_callable($handler)) {
                        $result = $handler($data);
                        $output .= is_string($result) ? $result : '';
                    } elseif (is_string($handler) && view()->exists($handler)) {
                        $output .= view($handler, $data)->render();
                    } elseif (is_string($handler)) {
                        $output .= $handler;
                    }
                } catch (\Throwable $e) {
                    $this->restoreViewFactoryState($viewSnapshot);

                    Log::error("UI slot [{$slot}] rendering failed: ".$e->getMessage(), [
                        'slot' => $slot,
                        'exception' => $e,
                    ]);
                }
            }
        }

        if (! empty($this->actions[$slot])) {
            ob_start();
            $this->action($slot, $data);
            $output .= ob_get_clean();
        }

        return $output;
    }

    /**
     * Check if any handlers are registered for a given UI slot.
     */
    public function has(string $slot): bool
    {
        return ! empty($this->slots[$slot]) || ! empty($this->actions[$slot]);
    }

    /**
     * Execute an action hook with the given arguments.
     * Any unhandled exception from a listener is isolated and logged so that
     * one failing plugin callback does not crash the application lifecycle.
     */
    public function action(string $hook, mixed ...$args): void
    {
        if (empty($this->actions[$hook])) {
            return;
        }

        $listeners = $this->sortListeners($this->actions[$hook]);

        foreach ($listeners as $listener) {
            try {
                $listener['callback'](...$args);
            } catch (\Throwable $e) {
                Log::error("Action hook [{$hook}] execution failed: ".$e->getMessage(), [
                    'hook' => $hook,
                    'exception' => $e,
                ]);
            }
        }
    }

    /**
     * Run a value through all filter listeners for a given hook.
     * Any unhandled exception from a listener is isolated, logged, and the previous
     * valid value is preserved, allowing the filter pipeline to continue safely.
     */
    public function filter(string $hook, mixed $value, mixed ...$args): mixed
    {
        if (empty($this->filters[$hook])) {
            return $value;
        }

        $listeners = $this->sortListeners($this->filters[$hook]);

        foreach ($listeners as $listener) {
            try {
                $value = $listener['callback']($value, ...$args);
            } catch (\Throwable $e) {
                Log::error("Filter hook [{$hook}] execution failed: ".$e->getMessage(), [
                    'hook' => $hook,
                    'exception' => $e,
                ]);
            }
        }

        return $value;
    }

    /**
     * Remove action listeners for a hook, or all if callback is null.
     */
    public function removeAction(string $hook, ?callable $callback = null): void
    {
        if ($callback === null) {
            unset($this->actions[$hook]);

            return;
        }

        if (isset($this->actions[$hook])) {
            $this->actions[$hook] = array_values(array_filter(
                $this->actions[$hook],
                fn ($l) => $l['callback'] !== $callback
            ));
        }
    }

    /**
     * Remove filter listeners for a hook, or all if callback is null.
     */
    public function removeFilter(string $hook, ?callable $callback = null): void
    {
        if ($callback === null) {
            unset($this->filters[$hook]);

            return;
        }

        if (isset($this->filters[$hook])) {
            $this->filters[$hook] = array_values(array_filter(
                $this->filters[$hook],
                fn ($l) => $l['callback'] !== $callback
            ));
        }
    }

    /**
     * Check if an action has registered listeners.
     */
    public function hasAction(string $hook): bool
    {
        return ! empty($this->actions[$hook]);
    }

    /**
     * Check if a filter has registered listeners.
     */
    public function hasFilter(string $hook): bool
    {
        return ! empty($this->filters[$hook]);
    }

    /**
     * Get registered action listeners, optionally filtered by hook.
     */
    public function getActions(?string $hook = null): array
    {
        return $hook !== null ? ($this->actions[$hook] ?? []) : $this->actions;
    }

    /**
     * Get registered filter listeners, optionally filtered by hook.
     */
    public function getFilters(?string $hook = null): array
    {
        return $hook !== null ? ($this->filters[$hook] ?? []) : $this->filters;
    }

    /**
     * Sort listeners by priority (ascending).
     */
    protected function sortListeners(array $listeners): array
    {
        usort($listeners, fn ($a, $b) => $a['priority'] <=> $b['priority']);

        return $listeners;
    }

    /**
     * Snapshot the shared View Factory component/render state before executing a slot handler
     * so that a caught ViewException (which calls Factory::flushState()) does not corrupt
     * the parent Blade view's component stack.
     *
     * @return array<string, mixed>|null
     */
    protected function snapshotViewFactoryState(): ?array
    {
        try {
            $factory = view();
            if (! is_object($factory)) {
                return null;
            }

            $reader = \Closure::bind(function (): array {
                return [
                    'renderCount' => $this->renderCount ?? 0,
                    'componentStack' => $this->componentStack ?? [],
                    'componentData' => $this->componentData ?? [],
                    'currentComponentData' => $this->currentComponentData ?? [],
                    'slots' => $this->slots ?? [],
                    'slotStack' => $this->slotStack ?? [],
                    'obLevel' => ob_get_level(),
                ];
            }, $factory, $factory);

            return $reader();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Restore the shared View Factory component/render state after a slot handler exception.
     *
     * @param  array<string, mixed>|null  $snapshot
     */
    protected function restoreViewFactoryState(?array $snapshot): void
    {
        if (! $snapshot) {
            return;
        }

        try {
            while (ob_get_level() > ($snapshot['obLevel'] ?? 0)) {
                ob_end_clean();
            }

            $factory = view();
            if (! is_object($factory)) {
                return;
            }

            $writer = \Closure::bind(function (array $state): void {
                $this->renderCount = $state['renderCount'];
                $this->componentStack = $state['componentStack'];
                $this->componentData = $state['componentData'];
                $this->currentComponentData = $state['currentComponentData'];
                $this->slots = $state['slots'];
                $this->slotStack = $state['slotStack'];
            }, $factory, $factory);

            $writer($snapshot);
        } catch (\Throwable) {
            // Ignore restoration errors
        }
    }
}
