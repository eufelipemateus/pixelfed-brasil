# De/para da mesclagem com o upstream — 20/12/2026

Base comum: `665d9f9cc`; branch local: `2b8c7e6e4`; upstream: `552bdad9a`.
A mesclagem foi feita em `update-dev`. Esta lista contém exatamente os 179 caminhos que estavam em conflito: 63 conflitos de conteúdo, 104 arquivos locais modificados e removidos no upstream, 12 arquivos locais adicionados sem equivalente no upstream.

## Decisões de integração

- O build antigo (Laravel Mix, Vue 2 e `public/js`) sai; o upstream usa Vite, Vue 3 e `resources/js`.
- O status local foi alinhado aos valores `null`/string do banco, usados pelo upstream. As constantes locais e as rotinas de limpeza continuam disponíveis.
- A dependência local `felipemateus/laravel-analytics` foi mantida no Composer e no lockfile.
- O fluxo local de limpeza de instâncias, a sincronização das mensagens diretas legadas, o agendamento mensal de contas populares e o padrão `image/webp` foram integrados ao código novo.
- As preferências locais de notificações por email da tela Blade foram movidas para `resources/js/pages/settings/notifications.vue` e para o endpoint de configurações correspondente.
- O limite diário de publicações continua em `AccountService::canPost` e nas rotas de composição/API. O limite de sessões simultâneas continua no login e no middleware `RefreshSessionActivity`.
- O contador de usuários online do rodapé antigo foi integrado a `resources/views/webui.blade.php`, `SiteFooter.vue` e `LandingFooter.vue`.
- Os links locais de doação foram integrados aos rodapés novos, a rota `/site/donate` foi restaurada e a página de doação usa o layout atual.
- A página Sobre do Pixelfed Brasil foi integrada a `resources/js/pages/site/about.vue` com conteúdo traduzido da branch local e metadados personalizados no `SiteController`.
- Para os demais arquivos de interface removidos, a tabela aponta o novo local arquitetural. Alterações visuais ou de texto feitas nesses arquivos antigos não foram copiadas automaticamente para Vue 3; a tabela registra essa necessidade de revisão.

A coluna **Δ local** mostra linhas adicionadas/removidas pela branch local em relação à base comum. Use `git diff 665d9f9cc..2b8c7e6e4 -- <caminho>` para ver o patch local exato.

## Arquivos em conflito

| Arquivo local | Δ local (+/−) | Destino na atualização | Tratamento |
| --- | ---: | --- | --- |
| `.node-version` | 1/1 | `.node-version` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `README.md` | 48/0 | `README.md` | Mesmo arquivo; integração local ajustada |
| `app/Console/Commands/Dev/ExportLanguages.php` | 6/0 | `app/Console/Commands/Dev/ExportLanguages.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/Admin/AdminInstanceController.php` | 3/3 | `app/Http/Controllers/Api/V1Dot2/Admin/ServersController.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Http/Controllers/Admin/AdminReportController.php` | 29/27 | `app/Http/Controllers/Api/V1Dot2/Admin/ReportsController.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Http/Controllers/Admin/AdminUserController.php` | 11/9 | `app/Http/Controllers/Api/V1Dot2/Admin/UsersController.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Http/Controllers/Api/ApiV1Controller.php` | 97/3 | `app/Http/Controllers/Api/ApiV1Controller.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/Auth/LoginController.php` | 31/4 | `app/Http/Controllers/Auth/LoginController.php` | Mesmo arquivo; integração local ajustada |
| `app/Http/Controllers/AvatarController.php` | 3/1 | `app/Http/Controllers/AvatarController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/ComposeController.php` | 19/7 | `app/Http/Controllers/ComposeController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/CuratedRegisterController.php` | 1/1 | `app/Http/Controllers/CuratedRegisterController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/FederationController.php` | 40/5 | `app/Http/Controllers/FederationController.php` | Mesmo arquivo; integração local ajustada |
| `app/Http/Controllers/LandingController.php` | 2/0 | `app/Http/Controllers/LandingController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/MobileController.php` | 2/2 | `app/Http/Controllers/MobileController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/PageController.php` | 16/11 | `app/Http/Controllers/Api/V1Dot2/Admin/PagesController.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Http/Controllers/ProfileController.php` | 6/3 | `app/Http/Controllers/ProfileController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/Settings/HomeSettings.php` | 58/2 | `app/Http/Controllers/Api/V1Dot2/Settings/` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Http/Controllers/SettingsController.php` | 6/6 | `app/Http/Controllers/SettingsController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/SiteController.php` | 16/11 | `app/Http/Controllers/SiteController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/StatusController.php` | 3/2 | `app/Http/Controllers/StatusController.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Http/Controllers/UserInviteController.php` | 5/3 | `app/Http/Controllers/Api/V1Dot2/Admin/InvitesController.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `app/Jobs/DeletePipeline/DeleteRemoteProfilePipeline.php` | 103/11 | `app/Jobs/DeletePipeline/DeleteRemoteProfilePipeline.php` | Mesmo arquivo; integração local ajustada |
| `app/Jobs/InboxPipeline/DeleteWorker.php` | 26/25 | `app/Jobs/InboxPipeline/DeleteWorker.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Jobs/InboxPipeline/InboxValidator.php` | 12/1 | `app/Jobs/InboxPipeline/InboxValidator.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Jobs/InboxPipeline/InboxWorker.php` | 6/0 | `app/Jobs/InboxPipeline/InboxWorker.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Jobs/VideoPipeline/VideoThumbnail.php` | 5/1 | `app/Jobs/VideoPipeline/VideoThumbnail.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Models/Profile.php` | 57/1 | `app/Models/Profile.php` | Mesmo arquivo; integração local ajustada |
| `app/Models/User.php` | 61/3 | `app/Models/User.php` | Mesmo arquivo; integração local ajustada |
| `app/Services/AccountService.php` | 85/1 | `app/Services/AccountService.php` | Mesmo arquivo; integração local ajustada |
| `app/Services/DirectMessageService.php` | 89/3 | `app/Services/DirectMessageService.php` | Mesmo arquivo; integração local ajustada |
| `app/Services/FollowerService.php` | 12/22 | `app/Services/FollowerService.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Services/InstanceService.php` | 68/5 | `app/Services/InstanceService.php` | Mesmo arquivo; integração local ajustada |
| `app/Services/Status/UpdateStatusService.php` | 2/0 | `app/Services/Status/UpdateStatusService.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Transformer/ActivityPub/ProfileTransformer.php` | 2/1 | `app/Transformer/ActivityPub/ProfileTransformer.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Transformer/Api/AccountTransformer.php` | 1/0 | `app/Transformer/Api/AccountTransformer.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Util/ActivityPub/Inbox/HandlesFeatureRequests.php` | 2/1 | `app/Util/ActivityPub/Inbox/HandlesFeatureRequests.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `app/Util/ActivityPub/Outbox.php` | 2/1 | `app/Services/Federation/OutboxService.php` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `bootstrap/app.php` | 47/4 | `bootstrap/app.php` | Mesmo arquivo; integração local ajustada |
| `bootstrap/scheduledtasks.php` | 4/0 | `bootstrap/scheduledtasks.php` | Mesmo arquivo; integração local ajustada |
| `composer.json` | 1/0 | `composer.json` | Mesmo arquivo; integração local ajustada |
| `composer.lock` | 673/568 | `composer.lock` | Mesmo arquivo; integração local ajustada |
| `config/app.php` | 0/70 | `config/app.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `config/pixelfed.php` | 25/6 | `config/pixelfed.php` | Mesmo arquivo; integração local ajustada |
| `lang/locales.json` | 8/3 | `lang/locales.json` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `package-lock.json` | 882/1954 | `package-lock.json` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `package.json` | 14/5 | `package.json` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `public/_lang/locales.json` | -/- | `lang/locales.json` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
| `public/js/account-import.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/admin.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/admin_invite.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/app.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/changelog.bundle.9dc0b382152dc680.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/compose-classic.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/compose.chunk.5eeacc8978eec01c.js.LICENSE.txt` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/compose.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/daci.chunk.e8974c10bcdb37ff.js.LICENSE.txt` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/discover.chunk.2ef59d8713b582e2.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/discover~findfriends.chunk.79183d4cf0d06e0d.js.LICENSE.txt` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/dms.chunk.06d918e7b3c23351.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/group-status.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/group-topic-feed.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups-page-about.c62f973f956d4e76.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups-page-media.27c902ee73ad8bf9.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups-page-members.c779f77332aaafa6.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups-page-topics.51a95e3f021c4f62.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups-page.450e1522c60a03bf.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/groups.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/i18n.bundle.cfb1ad80fa7c2dc1.js` | 0/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/landing.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/landing.js.LICENSE.txt` | 2/0 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/manifest.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/profile.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/remote_auth.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/settings.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/spa.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/status.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/stories.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/story-compose.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/timeline.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/vendor.js` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/js/vendor.js.LICENSE.txt` | 10/9 | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/mix-manifest.json` | -/- | `resources/js/ → public/build/ (Vite)` | Arquivo antigo removido; personalização local requer revisão no destino |
| `public/sw.js` | -/- | `public/sw.js` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/assets/components/AccountImport.vue` | 3/3 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/Language.vue` | 5/5 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/admin/AdminSettings.vue` | 37/0 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/discover/Hashtags.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/groups/partials/ContextMenu.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/groups/partials/MemberLimitInteractionsModal.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/groups/partials/SelfFeed.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/invite/AdminInvite.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/Directory.vue` | 231/134 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/Explore.vue` | 158/41 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/Index.vue` | 9/2 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/partials/PostCard.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/partials/UserCard.vue` | 3/3 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/sections/footer.vue` | 28/21 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/landing/sections/nav.vue` | 3/6 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/modal/ReportPost.vue` | 2/2 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/navbar.vue` | 670/694 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/post/PostContent.vue` | 4/3 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/post/PostHeader.vue` | 3/18 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/post/ReadMore.vue` | 41/3 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/profile/ProfileFollowers.vue` | 4/0 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/profile/ProfileFollowing.vue` | 6/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/profile/ProfileSidebar.vue` | 58/44 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/rightbar.vue` | 10/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/sidebar.vue` | 13/9 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/partials/timeline/Notification.vue` | 39/3 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/presenter/VideoPlayer.vue` | 1/28 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/remote-auth/GettingStartedComponent.vue` | 1/1 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/components/sections/Timeline.vue` | 8/8 | `resources/js/components/ ou resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/app.js` | 19/23 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/ComposeClassic.vue` | 56/56 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/ComposeModal.vue` | 4/1 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/PostComponent.vue` | 2/2 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/Profile.vue` | 19/12 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/StoryCompose.vue` | 1/1 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/StoryViewer.vue` | 18/18 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/components/Timeline.vue` | 7/7 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/assets/js/i18n/en-US.json` | 2/0 | `resources/js/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/account/verify_email.blade.php` | 39/31 | `resources/js/pages/settings/ ou resources/views/auth/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/admin/newsroom/home.blade.php` | 1/1 | `resources/js/pages/admin/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/admin/pages/home.blade.php` | 6/6 | `resources/js/pages/admin/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/admin/partial/sidenav.blade.php` | 37/31 | `resources/js/pages/admin/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/admin/users/home.blade.php` | 16/16 | `resources/js/pages/admin/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/auth/checkpoint.blade.php` | 10/10 | `resources/js/pages/settings/ ou resources/views/auth/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/auth/curated-register/partials/step-2.blade.php` | 1/1 | `resources/views/auth/curated-register/partials/step-2.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/auth/oauth/authorize.blade.php` | 72/1 | `resources/views/auth/oauth/authorize.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/auth/passwords/email.blade.php` | 4/1 | `resources/views/auth/passwords/email.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/auth/sudo.blade.php` | 7/7 | `resources/views/auth/sudo.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/errors/503.blade.php` | 49/10 | `resources/views/errors/503.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/layouts/app.blade.php` | 1/1 | `resources/js/App.vue + resources/views/webui.blade.php` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/layouts/partial/footer.blade.php` | 6/2 | `resources/js/components/SiteFooter.vue`, `resources/js/components/landing/LandingFooter.vue` e `resources/views/webui.blade.php` | Contador online e link de doação integrados nos rodapés novos |
| `resources/views/layouts/spa.blade.php` | 4/2 | `resources/js/App.vue + resources/views/webui.blade.php` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/profile/show.blade.php` | 32/31 | `resources/js/pages/profile/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/abusive/comment.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/abusive/post.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/abusive/profile.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/sensitive/comment.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/sensitive/post.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/sensitive/profile.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/spam/comment.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/spam/post.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/report/spam/profile.blade.php` | 1/1 | `resources/js/components/ e resources/js/pages/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/aliases/index.blade.php` | 1/1 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/email.blade.php` | 72/0 | `resources/js/pages/settings/notifications.vue + app/Http/Controllers/Api/V1Dot2/Settings/NotificationsController.php` | Blade removido; preferências de email migradas para API e Vue 3 |
| `resources/views/settings/invites/home.blade.php` | 53/35 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/migration/index.blade.php` | 1/1 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/parental-controls/invite-register-form.blade.php` | 1/1 | `resources/views/settings/parental-controls/invite-register-form.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/settings/partial/sidebar.blade.php` | 2/2 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/privacy.blade.php` | 249/846 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/remove/permanent.blade.php` | 4/14 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/settings/remove/temporary.blade.php` | 4/14 | `resources/js/pages/settings/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/site/about.blade.php` | 296/231 | `resources/js/pages/site/about.vue`, `resources/views/webui.blade.php` e `SiteController::about` | Missão, história, independência, LGPD, responsável, apoio e metadados integrados |
| `resources/views/site/contact/admin-response.blade.php` | 1/1 | `resources/views/site/contact/admin-response.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/fediverse.blade.php` | 2/7 | `resources/views/site/fediverse.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help.blade.php` | 18/18 | `resources/views/site/help.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/curated-onboarding.blade.php` | 1/1 | `resources/views/site/help/curated-onboarding.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/discover.blade.php` | 6/22 | `resources/views/site/help/discover.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/dm.blade.php` | 12/47 | `resources/views/site/help/dm.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/getting-started.blade.php` | 94/45 | `resources/views/site/help/getting-started.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/hashtags.blade.php` | 42/44 | `resources/views/site/help/hashtags.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/safety-tips.blade.php` | 13/31 | `resources/views/site/help/safety-tips.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/sharing-media.blade.php` | 121/126 | `resources/views/site/help/sharing-media.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/timelines.blade.php` | 8/13 | `resources/views/site/help/timelines.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/help/your-profile.blade.php` | 91/124 | `resources/views/site/help/your-profile.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/index.blade.php` | 44/0 | `resources/js/pages/site/ ou resources/views/site/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/site/intents/follow.blade.php` | 1/1 | `resources/js/pages/site/ ou resources/views/site/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/site/language.blade.php` | 1/1 | `resources/views/site/language.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/news/partial/nav.blade.php` | 4/4 | `resources/js/pages/site/ ou resources/views/site/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/site/opensource.blade.php` | 7/2 | `resources/views/site/opensource.blade.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `resources/views/site/partial/sidebar.blade.php` | 13/13 | `resources/js/pages/site/ ou resources/views/site/` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/status/reply.blade.php` | 13/5 | `resources/js/components/PostDetail.vue` | Arquivo antigo removido; personalização local requer revisão no destino |
| `resources/views/status/show.blade.php` | 42/3 | `resources/js/components/PostDetail.vue` | Arquivo antigo removido; personalização local requer revisão no destino |
| `routes/api.php` | 6/0 | `routes/api.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `routes/web.php` | 27/9 | `routes/web.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `tests/Feature/VideoPipeline/VideoThumbnailStrandedVideoTest.php` | 1/1 | `tests/Feature/VideoPipeline/VideoThumbnailStrandedVideoTest.php` | Mesmo arquivo; trecho sobreposto atualizado pelo upstream |
| `webpack.mix.js` | 5/1 | `vite.config.ts` | Arquivo antigo removido; funcionalidade tem novo ponto de integração (comparar diferenças locais) |
