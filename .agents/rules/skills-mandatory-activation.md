# Regras Obrigatórias de Ativação e Leitura de Skills

Sempre que você estiver planejando, projetando, implementando ou revisando código neste projeto, você **DEVE OBRIGATORIAMENTE** ativar e ler as skills pertinentes antes de escrever qualquer código.

---

## 1. Ao Criar ou Modificar uma Nova Funcionalidade (`Feature Development`)

Antes de planejar ou alterar controllers, models, policies, rotas ou telas, você **DEVE LER E APLICAR**:

1. **Segurança & Arquitetura**:
   - [`frnkln-feature-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/frnkln-feature-development/SKILL.md)
     - **Verificação de Roles**: NUNCA verificar apenas `Admin`. SEMPRE verificar `Super Admin` junto (`$user->hasAnyRole(['Super Admin', 'Admin'])`) ou permissões granulares Spatie (`$user->can(...)`).
     - **Autorização**: Toda rota/recurso deve passar por Policy e Gates.
     - **Path Confinement**: Uso obrigatório de `realpath()` estrito contra Directory Traversal em manipulações dinâmicas de arquivos e diretórios.
     - **Prevenção de XSS**: Proibido `dangerouslySetInnerHTML` sem pipeline de sanitização rigoroso; proibida concatenação direta de dados de usuários em strings HTML.
     - **Destructive Throttling**: Operações destrutivas com middleware `throttle:frnkln.destructive`.
     - **Auditoria**: Registro em `AuditLog` para ações administrativas.

2. **Design Visual & UI**:
   - [`frontend-design`](file:///d:/Development/Laravel/Frnkln/.agents/skills/frontend-design/SKILL.md) e [`tailwindcss-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/tailwindcss-development/SKILL.md)
     - Padrão de layout do container principal: `container py-6 px-4 mx-auto` ou `container py-6 px-4 mx-auto` (proibido `max-w-*` restritivo arbitrário no wrapper principal).
     - Componentes semânticos: NUNCA usar classes inline de cores (ex: `border-amber-500 bg-amber-50`) em `Button`, `Badge` ou `Alert`; SEMPRE usar `variant="warning"`, `variant="info"`, etc.
     - Modais: NUNCA usar `alert()`, `confirm()` ou `prompt()` nativos do navegador; SEMPRE usar `AlertDialog` ou `Dialog`.
     - Tipografia, contraste adequado, estados de hover e micro-interações refinadas.

3. **Front-end Inertia & React**:
   - [`inertia-react-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/inertia-react-development/SKILL.md) e [`wayfinder-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/wayfinder-development/SKILL.md)
     - Formulários com `useForm`, navegação com `<Link>`, prefetching, visitas instantâneas e rotas tipadas com Wayfinder (`@/actions/...` ou `@/routes/...`).

4. **Notificações**:
   - [`notification-system`](file:///d:/Development/Laravel/Frnkln/.agents/skills/notification-system/SKILL.md)
     - Utilizar o `NotificationService` centralizado (`NotificationData`) com suporte bilíngue (`pt_BR` e `en`) sempre que emitir avisos ou notificações ao usuário.

---

## 2. Ao Criar ou Modificar um Plugin (`Plugin Development`)

Sempre que for criar um novo plugin, refatorar um existente ou estender funcionalidades sob `resources/plugins/{plugin-id}`, você **DEVE LER E COMPREENDER OBRIGATORIAMENTE**:

1. **Guia Definitivo de Plugins**:
   - [`frnkln-plugin-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/frnkln-plugin-development/SKILL.md)
     - Estrutura completa de pastas em `resources/plugins/{plugin-id}/`.
     - Manifesto `plugin.json` (com `id`, `name`, `icon`, `class`, `frontend.alias`, `frontend.root`, `frontend.npm_dependencies`, `permissions_namespace`).
     - Classe principal implementando `Frnkln\Plugins\Contracts\PluginInterface` e `Frnkln\Plugins\Contracts\PermissionProviderInterface`.
     - Ciclo de vida: `install()` e `uninstall()` com limpeza completa e reversão de permissões Spatie vinculadas.
     - Scaffolding via Artisan: `php artisan frnkln:plugin:create {Name}` e `php artisan frnkln:make:crud {Model} --plugin={pluginId}`.
     - Validação com `php artisan frnkln:plugin:validate` e dependências NPM com `php artisan frnkln:plugin:sync-npm`.

2. **Estilo e Formato da Página de Configurações do Plugin**:
   - **Formato A (Declarativo Automático)**:
     - Definido em `config/settings_schema.json` (ou `.php`).
     - Geração automática de UI via `SmartForm` e persistência na tabela `settings`.
   - **Formato B (Customizado em React Inertia)**:
     - Deve usar obrigatoriamente `<AppLayout>` no topo e `<SystemSettingsLayout>` no conteúdo.
     - Cabeçalho: `<Heading variant="xsmall" title={...} description={...} />`.
     - Cards: `<Card className="shadow-xs border-border/80 pt-0">` com `<CardHead headerClassName="py-6 border-b bg-muted/20" />`.
     - Linhas de configuração: `<div className="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">` com `<Label className="text-sm font-semibold cursor-pointer">` e `<Switch />`.
     - Botão de envio com `IconDeviceFloppy` e feedback de erros com `toast.error` (`sonner`).

3. **Visual Page Builder (se o plugin fornecer blocos visuais)**:
   - [`frnkln-builder-element-development`](file:///d:/Development/Laravel/Frnkln/.agents/skills/frnkln-builder-element-development/SKILL.md)
     - Registro via `UiBlocksRegistry`, auto-descoberta no plugin e paridade visual de 100% entre o Canvas do Builder e o Tema Público.
