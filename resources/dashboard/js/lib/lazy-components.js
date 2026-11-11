/**
 * Heavy page components live in their own chunks and are mounted on demand.
 *
 * Markup: <div x-ignore data-alpine-lazy="name" x-data="name({...})">. The loader imports the module,
 * registers it with Alpine.data() and initialises the element once the code is available.
 * Modules are discovered server-side by file name (kebab-case file → camelCase component name) in
 * resources/dashboard/js/components and resources/plugins/{plugin}/resources/js/components, and
 * rendered by FrontendAssetService as a JSON map of { name: versioned module URL }.
 */
const manifest = JSON.parse(document.getElementById('lazy-components-manifest')?.textContent || '{}');

const loaders = Object.fromEntries(Object.entries(manifest).map(([name, url]) => [name, () => import(url)]));

const registered = new Set();

async function mountOne(Alpine, el) {
    const name = el.dataset.alpineLazy;
    const load = loaders[name];
    if (!load || el._lazyMounting) {
        return;
    }
    el._lazyMounting = true;

    const { default: component } = await load();
    if (!registered.has(name)) {
        Alpine.data(name, component);
        registered.add(name);
    }

    el.removeAttribute('data-alpine-lazy');
    el.removeAttribute('x-ignore');
    // The x-ignore directive leaves these flags behind; initTree() skips the element while they exist.
    delete el._x_ignore;
    delete el._x_ignoreSelf;
    Alpine.initTree(el);

    // Lazy components nested inside this one were skipped while it was ignored.
    await mountLazyComponents(Alpine, el);
}

export async function mountLazyComponents(Alpine, root = document) {
    const candidates = [];
    if (root instanceof Element && root.matches('[data-alpine-lazy]')) {
        candidates.push(root);
    }
    if (root.querySelectorAll) {
        candidates.push(...root.querySelectorAll('[data-alpine-lazy]'));
    }

    // Mount outermost components first; nested ones are mounted once their parent is initialised.
    const outermost = candidates.filter((el) => !el.parentElement?.closest('[data-alpine-lazy]'));

    await Promise.all(outermost.map((el) => mountOne(Alpine, el)));
}

export function registerLazyComponents(Alpine) {
    const mount = (root) => mountLazyComponents(Alpine, root);
    window.mountLazyComponents = mount;
    document.addEventListener('alpine:initialized', () => mount(document));
    document.addEventListener('livewire:navigated', () => mount(document));
}
