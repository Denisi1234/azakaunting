<?php
/**
 * @var object $user_info
 * @var array  $allowed_modules
 * @var array  $config
 */

use App\Libraries\AzaIcons;
use App\Libraries\NavigationRegistry;
use Config\Services;

$loginSuccess  = session()->getFlashdata('login_success');
$nav           = NavigationRegistry::fromContext($user_info, $allowed_modules, Services::request());
$apps          = $nav['apps'] ?? [];
$searchEntries = $nav['searchEntries'] ?? [];
?>

<?= view('partial/header', ['launcherNav' => $nav]) ?>

<section
    class="aza-launcher"
    id="aza-launcher"
    aria-label="Applications"
    data-base-url="<?= esc(site_url(), 'attr') ?>"
    data-search-entries="<?= esc(json_encode($searchEntries, JSON_UNESCAPED_SLASHES), 'attr') ?>"
>
    <?php if ($loginSuccess): ?>
        <div class="alert alert-success" role="status"><?= esc($loginSuccess) ?></div>
    <?php endif; ?>

    <div class="aza-launcher-search-wrap">
        <div class="aza-launcher-search-box">
            <span class="aza-launcher-search-icon"><?= AzaIcons::ui('search', 16) ?></span>
            <input
                type="search"
                id="aza-launcher-search"
                class="aza-launcher-search-input"
                placeholder="Search apps and menus..."
                autocomplete="off"
                aria-label="Search apps and menus"
            >
            <button type="button" id="aza-launcher-search-clear" class="aza-launcher-search-clear" aria-label="Clear search">
                <?= AzaIcons::ui('x', 13) ?>
            </button>
        </div>
        <div class="aza-launcher-results" id="aza-launcher-results" role="listbox" aria-label="Matching menus"></div>
    </div>

    <div class="aza-launcher-grid">
        <?php foreach ($apps as $app): ?>
            <?php
            $keywords = [$app['label']];

            foreach ($app['menus'] as $menu) {
                $keywords[] = $menu['label'];

                if (isset($menu['children'])) {
                    foreach ($menu['children'] as $child) {
                        $keywords[] = $child['label'];
                    }
                }
            }
            ?>
            <a
                href="<?= site_url($app['url']) ?>"
                class="aza-app-tile"
                data-app-keywords="<?= esc(implode(' ', $keywords), 'attr') ?>"
            >
                <span class="aza-app-tile-box">
                    <?= AzaIcons::app($app['icon'], 44) ?>
                </span>
                <span class="aza-app-tile-label"><?= esc($app['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="aza-launcher-empty" id="aza-launcher-empty" style="display:none;">
        No matching apps found.
    </div>
</section>

<?= view('partial/footer') ?>
