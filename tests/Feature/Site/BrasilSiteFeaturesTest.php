<?php

use App\Services\SessionService;
use Illuminate\Support\Facades\Cache;

function brasilSiteStructuredData(string $html): array
{
    if (! preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches)) {
        throw new RuntimeException('Missing JSON-LD script.');
    }

    return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    $this->withoutVite();
    config([
        'pixelfed.domain.app' => 'pixelfed.test',
        'pixelfed.brasil.enabled' => true,
        'instance.limit_users_active.enabled' => true,
    ]);
    Cache::forget(SessionService::CACHE_KEY);
});

it('renders the Brasil about content in HTML at both URLs', function () {
    SessionService::setActiveSession('test-session', 123);

    foreach (['/about', '/site/about'] as $path) {
        $this->withHeader('Accept-Language', 'pt-BR')->get($path)
            ->assertOk()
            ->assertSee(__('site.about_title'))
            ->assertSee(__('site.our_mission'))
            ->assertSee(__('site.history_2022_title'))
            ->assertSee('janeiro de 2025')
            ->assertSee('href="https://pixelfed.com.br/eufelipemateus"', false)
            ->assertSee('href="https://pixelfed.com.br/pedrohavay"', false)
            ->assertSee('href="https://pixelfed.com.br/EduardoAlves"', false)
            ->assertSee('1 '.__('site.online_users'))
            ->assertSee('https://apoia.se/pixelfedbrasil')
            ->assertSee('application/ld+json', false)
            ->assertDontSee('id="app"', false);
    }
});

it('publishes connected structured data for the about, donate and app pages', function () {
    foreach (['/about' => 'AboutPage', '/donate' => 'WebPage', '/app' => 'WebPage'] as $path => $pageType) {
        $schema = brasilSiteStructuredData($this->get($path)->assertOk()->getContent());
        $nodes = array_column($schema['@graph'], null, '@type');

        expect($schema['@context'])->toBe('https://schema.org');
        expect($nodes[$pageType]['url'])->toBe(url($path));
        expect($nodes[$pageType]['isPartOf']['@id'])->toBe(url('/').'#website');
        expect($nodes['WebSite']['publisher']['@id'])->toBe(url('/').'#organization');
        expect($nodes['Organization']['logo'])->toBe(url('/img/pixelfed_transparent.png'));

        if ($path === '/about') {
            $people = array_column(array_filter($schema['@graph'], fn ($node) => $node['@type'] === 'Person'), null, 'name');

            expect($nodes['AboutPage']['mainEntity']['@id'])->toBe(url('/').'#organization');
            expect(array_column($nodes['Organization']['member'], '@id'))->toBe([
                'https://pixelfed.com.br/eufelipemateus',
                'https://pixelfed.com.br/pedrohavay',
                'https://pixelfed.com.br/EduardoAlves',
            ]);
            expect($people['Felipe Mateus']['url'])->toBe('https://pixelfed.com.br/eufelipemateus');
            expect($people['Pedro Havay']['url'])->toBe('https://pixelfed.com.br/pedrohavay');
            expect($people['Eduardo Alves']['url'])->toBe('https://pixelfed.com.br/EduardoAlves');
        }

        if ($path === '/donate') {
            expect($nodes['WebPage']['potentialAction']['@id'])->toBe($nodes['DonateAction']['@id']);
            expect($nodes['DonateAction']['target'])->toBe('https://apoia.se/pixelfedbrasil');
            expect($nodes['DonateAction']['recipient']['@id'])->toBe(url('/').'#organization');
        }

        if ($path === '/app') {
            expect($nodes['WebPage']['mainEntity']['@id'])->toBe($nodes['SoftwareApplication']['@id']);
            expect($nodes['SoftwareApplication']['url'])->toBe('https://pixelfed.app.br');
            expect($nodes['SoftwareApplication']['installUrl'])->toBe([
                'https://snapcraft.io/pixelfed-brasil',
                'https://apps.microsoft.com/detail/9ntgldsdchpx',
                'https://play.google.com/store/apps/details?id=br.com.pixelfed.app',
            ]);
            expect($nodes['SoftwareApplication'])->not->toHaveKey('downloadUrl');
        }
    }
});

it('renders the donation content in HTML at both URLs', function () {
    foreach (['/donate', '/site/donate'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertSee('https://apoia.se/pixelfedbrasil')
            ->assertSee(__('site.donate_title'))
            ->assertSee(__('site.donate_storage_title'))
            ->assertDontSee('id="app"', false);
    }
});

it('renders the app page in HTML with every original download destination', function () {
    foreach (['/app', '/site/app'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertSee(__('site.app_title'))
            ->assertSee(__('site.app_features_title'))
            ->assertSee('https://pixelfed.app.br')
            ->assertSee('https://snapcraft.io/pixelfed-brasil')
            ->assertSee('https://apps.microsoft.com/detail/9ntgldsdchpx')
            ->assertSee('https://play.google.com/store/apps/details?id=br.com.pixelfed.app')
            ->assertSee('/img/site/app/snap-store.svg')
            ->assertSee('/img/site/app/microsoft-store.svg')
            ->assertSee('/img/site/app/google-play.png')
            ->assertSee('application/ld+json', false)
            ->assertDontSee('id="app"', false);
    }
});

it('uses the Brasil logo on local pages and the upstream icon in the system manifest', function () {
    foreach (['/about', '/donate', '/app'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertSee('rel="icon" type="image/png" href="/img/pixelfed_transparent.png"', false)
            ->assertSee('src="/img/pixelfed_transparent.png"', false);
    }

    $this->get('/manifest.json')
        ->assertOk()
        ->assertJsonPath('icons.0.src', '/img/pwa/icon-192.png');
});

it('restores the fork attribution on the open source page', function () {
    $this->withHeader('Accept-Language', 'pt-BR')->get('/site/open-source')
        ->assertOk()
        ->assertSee('Este site executa uma versão modificada do pixelfed')
        ->assertSee(__('site.warning_fork'), false)
        ->assertSee('https://github.com/eufelipemateus/pixelfed-brasil')
        ->assertSee('Mantido por')
        ->assertSee('https://felipemateus.com')
        ->assertDontSee('Powered by Pixelfed')
        ->assertDontSee('https://docs.pixelfed.org')
        ->assertDontSee('https://github.com/pixelfed/pixelfed');
});
