<?php

function install_package() {

    // При обновлении ICMS пересобирает опции контроллера (componentUpdate) и
    // применяет значения по умолчанию к полям со значением null (выключенные чекбоксы).
    // Запоминаем текущие опции ДО обновления, чтобы восстановить их в after_install_package().
    $GLOBALS['galleryplus_pre_options'] = null;
    try {
        $db = \cmsDatabase::getInstance();
        $row = $db->fetchAssoc($db->query("SELECT `options` FROM `{#}controllers` WHERE `name` = 'galleryplus'"));
        if ($row && isset($row['options'])) {
            $pre = \cmsModel::yamlToArray($row['options']);
            $GLOBALS['galleryplus_pre_options'] = is_array($pre) ? $pre : null;
        }
    } catch (\Throwable $e) {}

    $upload_dir = cmsConfig::get('upload_path') . 'galleryplus';
    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0755, true);
    }

    try {
        $menu_model = cmsCore::getModel('menu');
        if ($menu_model) {
            $existing = $menu_model->db->getRow(
                'menu_items', "menu_id = 1 AND url = 'galleryplus'", 'id'
            );
            if (!$existing) {
                $menu_model->addMenuItem([
                    'menu_id'     => 1,
                    'parent_id'   => 0,
                    'is_enabled'  => 1,
                    'title'       => 'Галерея',
                    'url'         => 'galleryplus',
                    'options'     => [
                        'target' => '_self',
                        'class'  => '',
                    ],
                    'groups_view' => [0],
                    'groups_hide' => null,
                ]);
            }
        }
    } catch (\Exception $e) {}

    return true;
}

function after_install_package() {

    $db = \cmsDatabase::getInstance();

    // Set default controller options
    // ЧИСТАЯ УСТАНОВКА: прежнее поведение без изменений (жёсткая запись дефолтного YAML).
    // ОБНОВЛЕНИЕ: настройки админа сохраняются (в т.ч. выключенные чекбоксы = null) —
    // ядро при componentUpdate подставляет дефолты вместо null, поэтому восстанавливаем.
    try {
        $options_yaml = "---\npreset_small: galleryplus_thumb\npreset_big: galleryplus_big\nordering: date_pub\norderto: desc\nlimit: 24\nview_all: [ ]\nlike: [ ]\nseo_h1: \"\"\nseo_title: \"\"\nseo_keys: \"\"\nseo_desc: \"\"\nnaming_scheme: mixed\nmax_file_size: 0\nmax_width: 0\nmax_height: 0\ndefault_mode: infinite\nshow_adult_in_feed: 1\nshow_adult_to_guests: 1\nhide_adult_for_underage: 0\nis_comments_photo: 1\nis_comments_album: null\nshow_original: 1\npreset_nocrop: galleryplus_nocrop\nuse_categories: 1\nuse_album_tags: 1\nuse_photo_tags: 1\nupload_karma: 0\nadult_karma: 0\nadult_rating: 0\nhide_empty_albums: 1\nhide_exif: null\nshow_embed_codes: 1\nhide_map: null\nshow_lightbox_desc: 1\nlogging_enabled: 1
billing_take_percent: 0
billing_percent: 0
billing_allow_user_price: 0
map_center_lat: 59.938933
map_center_lng: 30.315721\n";

        $pre = $GLOBALS['galleryplus_pre_options'] ?? null;

        if (is_array($pre)) {
            // ОБНОВЛЕНИЕ
            $defaults = \cmsModel::yamlToArray($options_yaml);
            if (!is_array($defaults)) { $defaults = []; }

            $row = $db->fetchAssoc($db->query("SELECT `options` FROM `{#}controllers` WHERE `name` = 'galleryplus'"));
            $current = ($row && isset($row['options'])) ? \cmsModel::yamlToArray($row['options']) : [];
            if (!is_array($current)) { $current = []; }

            // значения админа в приоритете (включая null); недостающие/новые ключи — из current/defaults
            $options = array_merge($current, $defaults, $pre);
            \cmsController::saveOptions('galleryplus', $options);
        } else {
            // ЧИСТАЯ УСТАНОВКА — как было в прежних версиях
            @$db->query("UPDATE `{#}controllers` SET `options` = '" . $db->escape($options_yaml) . "' WHERE `name` = 'galleryplus'");
        }
    } catch (\Throwable $e) {}

    // DB migrations
    try {
        $table_fields = $db->getTableFields('galleryplus_albums');
        $has = function ($col) use ($table_fields) { return in_array($col, $table_fields); };

        if (!$has('privacy')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `privacy` varchar(32) NOT NULL DEFAULT 'public' AFTER `ordering`");
        }
        if (!$has('privacy_password')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `privacy_password` varchar(255) DEFAULT NULL AFTER `privacy`");
        }
        if (!$has('privacy_users')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `privacy_users` text AFTER `privacy_password`");
        }
        if (!$has('comments_count')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `comments_count` int(11) unsigned DEFAULT '0' AFTER `photos_count`");
        }
        if (!$has('category_id')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `category_id` int(11) unsigned NOT NULL DEFAULT '0' AFTER `ordering`");
        }
        if (!$has('allow_upload')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `allow_upload` tinyint(1) NOT NULL DEFAULT '0' AFTER `privacy_users`");
        }
        if (!$has('is_paid')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `is_paid` tinyint(1) NOT NULL DEFAULT '0' AFTER `allow_upload`");
        }
        if (!$has('price')) {
            @$db->query("ALTER TABLE `{#}galleryplus_albums` ADD `price` decimal(10,2) DEFAULT NULL AFTER `is_paid`");
        }

        $photo_table_fields = $db->getTableFields('galleryplus_photos');
        $photo_has = function ($col) use ($photo_table_fields) { return in_array($col, $photo_table_fields); };

        if (!$photo_has('album_preview')) {
            @$db->query("ALTER TABLE `{#}galleryplus_photos` ADD `album_preview` tinyint(1) NOT NULL DEFAULT '0' AFTER `ordering`");
        }

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_categories` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `title` varchar(100) NOT NULL,
            `slug` varchar(100) NOT NULL,
            `description` text,
            `image` text,
            `ordering` int(11) unsigned NOT NULL DEFAULT '0',
            `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
            `items_count` int(11) unsigned NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`),
            UNIQUE KEY `slug` (`slug`),
            KEY `ordering` (`ordering`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_updates` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `latest_version` varchar(32) DEFAULT NULL,
            `release_url` varchar(255) DEFAULT NULL,
            `notified_version` varchar(32) DEFAULT NULL,
            `checked_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_logs` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `action` varchar(16) NOT NULL,
            `target_type` varchar(16) NOT NULL,
            `target_id` int(11) unsigned NOT NULL DEFAULT '0',
            `title` varchar(255) DEFAULT NULL,
            `user_id` int(11) unsigned NOT NULL DEFAULT '0',
            `owner_id` int(11) unsigned NOT NULL DEFAULT '0',
            `date_pub` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `action` (`action`),
            KEY `target_type` (`target_type`),
            KEY `target_id` (`target_id`),
            KEY `user_id` (`user_id`),
            KEY `owner_id` (`owner_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_favorites` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `photo_id` int(11) unsigned NOT NULL,
            `user_id` int(11) unsigned NOT NULL,
            `date_pub` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `photo_user` (`photo_id`,`user_id`),
            KEY `user_id` (`user_id`),
            KEY `photo_id` (`photo_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $tab_exists = $db->fetchAssoc($db->query("SELECT id FROM `{#}users_tabs` WHERE `name` = 'favorites' AND `controller` = 'galleryplus'"));
        if (!$tab_exists) {
            @$db->query("INSERT INTO `{#}users_tabs` (`title`, `controller`, `name`, `is_active`, `ordering`)
                VALUES ('Favorites', 'galleryplus', 'favorites', 1, 9)");
        }
    } catch (\Throwable $e) {}

    // Widget bindings: categories, map
    try {
        $widgets_to_bind = [
            ['name' => 'categories', 'title' => 'Категории',   'pages' => ['all']],
            ['name' => 'map',        'title' => 'Карта фото',  'pages' => ['galleryplus.albums', 'galleryplus.photos']],
        ];

        foreach ($widgets_to_bind as $wdef) {
            $widget = $db->fetchAssoc($db->query("SELECT `id` FROM `{#}widgets` WHERE `name` = '" . $db->escape($wdef['name']) . "' AND `controller` = 'galleryplus'"));
            if (!$widget) { continue; }

            $bind = $db->fetchAssoc($db->query("SELECT `id` FROM `{#}widgets_bind` WHERE `widget_id` = " . (int)$widget['id']));
            if (!$bind) {
                $db->query("INSERT INTO `{#}widgets_bind` (`widget_id`, `title`, `is_title`, `is_cacheable`) VALUES (" . (int)$widget['id'] . ", '" . $db->escape($wdef['title']) . "', 1, 1)");
                $bind_id = $db->insertId();
            } else {
                $bind_id = $bind['id'];
            }

            if (!$bind_id) { continue; }

            foreach ($wdef['pages'] as $page_name) {
                $page = $db->fetchAssoc($db->query("SELECT `id` FROM `{#}widgets_pages` WHERE `controller` = 'galleryplus' AND `name` = '" . $db->escape($page_name) . "'"));
                if (!$page) { continue; }

                $exists = $db->fetchAssoc($db->query("SELECT `id` FROM `{#}widgets_bind_pages` WHERE `bind_id` = " . (int)$bind_id . " AND `page_id` = " . (int)$page['id']));
                if (!$exists) {
                    $pos = 'pos_33';
                    $ordering = ($page_name === 'all' && $wdef['name'] === 'categories') ? 0 : 1;
                    $db->query("INSERT INTO `{#}widgets_bind_pages` (`bind_id`, `template`, `is_enabled`, `page_id`, `position`, `ordering`) VALUES (" . (int)$bind_id . ", 'modern', 1, " . (int)$page['id'] . ", '" . $db->escape($pos) . "', " . (int)$ordering . ")");
                }
            }
        }
    } catch (\Throwable $e) {}

    // Preset migration: update galleryplus_big to WebP height 960
    try {
        $preset_exists = $db->fetchAssoc($db->query("SELECT id FROM `{#}images_presets` WHERE `name` = 'galleryplus_big'"));
        if ($preset_exists) {
            @$db->query("UPDATE `{#}images_presets` SET `width` = NULL, `height` = 960, `quality` = 85, `convert_format` = 'webp' WHERE `name` = 'galleryplus_big'");
        }
    } catch (\Throwable $e) {}

    // Preset cleanup: remove obsolete galleryplus_album / galleryplus_thumb_h presets
    try {
        foreach (['galleryplus_album', 'galleryplus_thumb_h'] as $obsolete_preset) {
            $found = $db->fetchAssoc($db->query("SELECT id FROM `{#}images_presets` WHERE `name` = '" . $obsolete_preset . "'"));
            if ($found) {
                @$db->query("DELETE FROM `{#}images_presets` WHERE `name` = '" . $obsolete_preset . "'");
            }
        }
    } catch (\Throwable $e) {}

    // keep auto_approve option (do not remove)

    // Таблицы платного доступа к альбомам и оригиналам
    try {
        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_album_access` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int(11) unsigned NOT NULL,
            `album_id` int(11) unsigned NOT NULL,
            `date_pub` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_album` (`user_id`,`album_id`),
            KEY `album_id` (`album_id`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_original_access` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int(11) unsigned NOT NULL,
            `photo_id` int(11) unsigned NOT NULL,
            `date_pub` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_photo` (`user_id`,`photo_id`),
            KEY `photo_id` (`photo_id`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    } catch (\Throwable $e) {}

    // Таблицы секретных ссылок (share-token) и привязанных устройств
    try {
        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_share_links` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `token` varchar(32) NOT NULL,
            `album_id` int(11) unsigned NOT NULL DEFAULT '0',
            `photo_id` int(11) unsigned NOT NULL DEFAULT '0',
            `user_id` int(11) unsigned NOT NULL DEFAULT '0',
            `expires_at` datetime DEFAULT NULL,
            `max_devices` int(11) unsigned NOT NULL DEFAULT '0',
            `single_use` tinyint(1) NOT NULL DEFAULT '0',
            `hide_preview` tinyint(1) NOT NULL DEFAULT '0',
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `opens` int(11) unsigned NOT NULL DEFAULT '0',
            `last_open_at` datetime DEFAULT NULL,
            `date_pub` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token` (`token`),
            KEY `album_id` (`album_id`),
            KEY `photo_id` (`photo_id`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_share_devices` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `link_id` int(11) unsigned NOT NULL,
            `device_id` varchar(64) NOT NULL,
            `ip` varchar(45) DEFAULT NULL,
            `user_agent` varchar(255) DEFAULT NULL,
            `date_pub` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `link_device` (`link_id`,`device_id`),
            KEY `link_id` (`link_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

        $col = @$db->query("SHOW COLUMNS FROM `{#}galleryplus_share_links` LIKE 'hide_preview'");
        if (!$col || !$db->fetchAssoc($col)) {
            @$db->query("ALTER TABLE `{#}galleryplus_share_links` ADD COLUMN `hide_preview` tinyint(1) NOT NULL DEFAULT '0' AFTER `single_use`");
        }
    } catch (\Throwable $e) {}

    // Токены мобильного API
    try {
        @$db->query("CREATE TABLE IF NOT EXISTS `{#}galleryplus_api_tokens` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int(11) unsigned NOT NULL,
            `token_hash` varchar(64) NOT NULL,
            `token_hint` varchar(8) NOT NULL DEFAULT '',
            `device_name` varchar(100) NOT NULL DEFAULT '',
            `device_id` varchar(64) NOT NULL DEFAULT '',
            `ip` varchar(45) DEFAULT NULL,
            `user_agent` varchar(255) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT '1',
            `last_used_at` datetime DEFAULT NULL,
            `expires_at` datetime DEFAULT NULL,
            `date_pub` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    } catch (\Throwable $e) {}

    // Регистрация billing-действий (платная загрузка, просмотр альбома, оригинал)
    try {
        if ($db->isTableExists('billing_actions')) {

            $billing_actions = [
                'add_photo'          => 'Загрузка фото в галерею',
                'view_album'         => 'Просмотр альбома (первые 3 фото)',
                'download_original'  => 'Скачивание оригинала фото',
            ];

            // Цены по умолчанию (0) — фича выключена, включается админом через «Цены»
            $prices_yaml = "---\n3: 0\n4: 0\n5: 0\n6: 0\n";

            foreach ($billing_actions as $action_name => $action_title) {
                $exists = $db->fetchAssoc($db->query("SELECT id FROM `{#}billing_actions` WHERE `controller` = 'galleryplus' AND `name` = '" . $db->escape($action_name) . "'"));
                if ($exists) { continue; }
                $db->query("INSERT INTO `{#}billing_actions` (`controller`, `name`, `title`, `prices`)
                    VALUES ('galleryplus', '" . $db->escape($action_name) . "', '" . $db->escape($action_title) . "', '" . $db->escape($prices_yaml) . "')");
            }
        }
    } catch (\Throwable $e) {}

    // Регистрация событий контроллера (хуки)
    try {
        $hooks = [
            'frontpage',
            'frontpage_types',
            'comments_targets',
            'fulltext_search',
            'tags_search',
            'tags_search_subjects',
            'user_tab_info',
            'user_tab_show',
            'adminpanel_menu',
        ];

        $ordering = (int)$db->fetchAssoc($db->query("SELECT MAX(`ordering`) AS m FROM `{#}events`"))['m'];

        foreach ($hooks as $event_name) {
            $exists = $db->fetchAssoc($db->query("SELECT id FROM `{#}events` WHERE `listener` = 'galleryplus' AND `event` = '" . $db->escape($event_name) . "'"));
            if ($exists) { continue; }
            $ordering++;
            @$db->query("INSERT INTO `{#}events` (`event`, `listener`, `ordering`, `is_enabled`) VALUES ('" . $db->escape($event_name) . "', 'galleryplus', " . $ordering . ", 1)");
        }
    } catch (\Throwable $e) {}

    return true;
}
