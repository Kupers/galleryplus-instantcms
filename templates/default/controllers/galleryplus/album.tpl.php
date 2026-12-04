<?php
    $sort = isset($sort) ? $sort : 'old';
    $grid_url = href_to('galleryplus', 'album', [$album['slug']]) . '.html' . ($sort === 'new' ? '?sort=new' : '');
    $this->addTplCSSName('galleryplus');
    $this->addTplJSName('galleryplus');
    $this->addTplJSName('jquery-cookie');
    $this->setPageTitle($album['title']);
    $this->setPageDescription($album['content'] ?? '');
?>

<div class="galleryplus album-view">
    <div class="galleryplus-header">
        <div>
            <h1><?php html($album['title']); ?></h1>
            <?php if (!empty($album['content'])) { ?>
                <p class="text-muted galleryplus-album-description"><?php echo nl2br(htmlspecialchars($album['content'])); ?></p>
            <?php } ?>
            <div class="text-muted small galleryplus-album-meta">
                <?php if (!empty($album['user'])) { ?>
                    <a href="<?php echo href_to('users', $album['user']['id']); ?>" class="galleryplus-album-user">
                        <?php echo htmlspecialchars($album['user']['nickname'] ?? ''); ?>
                    </a>
                    &middot;
                <?php } ?>
                <?php echo $album['photo_count'] ?? 0; ?> <?php echo (defined('LANG_GALLERYPLUS_PHOTOS') ? LANG_GALLERYPLUS_PHOTOS : 'photos'); ?>
                <?php if (!empty($category)) { ?>
                    &middot; <?php echo (defined('LANG_GALLERYPLUS_CATEGORY') ? LANG_GALLERYPLUS_CATEGORY : 'Категория'); ?>: <a href="<?php echo $category['url']; ?>"><?php echo htmlspecialchars($category['title']); ?></a>
                <?php } ?>
                <?php
                    $album_status = '';
                    if (!empty($album['is_paid'])) {
                        $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_PAID') ? LANG_GALLERYPLUS_ALBUM_STATUS_PAID : 'платный');
                    } else {
                    switch ($album['privacy'] ?? '') {
                        case 'password': $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_PASSWORD') ? LANG_GALLERYPLUS_ALBUM_STATUS_PASSWORD : 'закрыт паролем'); break;
                        case 'friends':  $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_FRIENDS') ? LANG_GALLERYPLUS_ALBUM_STATUS_FRIENDS : 'для друзей'); break;
                        case 'users':    $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_USERS') ? LANG_GALLERYPLUS_ALBUM_STATUS_USERS : 'для выбранных пользователей'); break;
                        case 'private':  $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_PRIVATE') ? LANG_GALLERYPLUS_ALBUM_STATUS_PRIVATE : 'только я'); break;
                        case 'adult':    $album_status = (defined('LANG_GALLERYPLUS_ALBUM_STATUS_ADULT') ? LANG_GALLERYPLUS_ALBUM_STATUS_ADULT : '18+'); break;
                    }
                    }
                ?>
                <?php if ($album_status) { ?>
                    &middot; <span class="galleryplus-album-status">&#128274; <?php echo htmlspecialchars($album_status); ?></span>
                <?php } ?>
            </div>
            <?php if (!empty($album_tags)) { ?>
                <div class="tags_bar mt-3">
                    <?php echo html_tags_bar($album_tags, 'galleryplus-album', 'btn btn-outline-secondary btn-sm icms-btn-tag', ''); ?>
                </div>
            <?php } ?>
        </div>
        <div class="galleryplus-toolbar">
            <?php if (!empty($can_upload)) { ?>
                <a href="<?php echo href_to('galleryplus', 'upload') . '?album_id=' . $album['id']; ?>" class="galleryplus-btn galleryplus-upload-btn">+ <?php echo (defined('LANG_GALLERYPLUS_UPLOAD') ? LANG_GALLERYPLUS_UPLOAD : 'Upload'); ?></a>
            <?php } ?>
            <?php if ($user->is_logged && ($is_owner || $user->is_admin || !empty($can_select))) { ?>
                <a href="<?php echo href_to('galleryplus', 'album', ['edit', $album['slug']]) . '.html'; ?>" class="galleryplus-btn">&#9998; <?php echo LANG_GALLERYPLUS_ALBUM_EDIT; ?></a>
            <?php } ?>
            <?php if ($user->is_logged && ($is_owner || $user->is_admin)) { ?>
                <button type="button" class="galleryplus-btn galleryplus-share-btn"
                        data-gp-share
                        data-gp-endpoint="<?php echo href_to('galleryplus', 'share'); ?>"
                        data-gp-album="<?php echo (int)$album['id']; ?>"
                        data-gp-photo="0"
                        data-gp-csrf="<?php echo cmsForm::getCSRFToken(); ?>"
                        data-gp-i18n="<?php echo htmlspecialchars(json_encode(galleryplus_share_i18n(), JSON_UNESCAPED_UNICODE), ENT_QUOTES); ?>"><span class="galleryplus-share-btn-icon"><?php echo string_replace_svg_icons('{solid%link}'); ?></span> <span class="galleryplus-share-btn-text"><?php echo defined('LANG_GALLERYPLUS_SHARE_SECRET') ? LANG_GALLERYPLUS_SHARE_SECRET : 'Секретная ссылка'; ?></span></button>
            <?php } ?>
        </div>
    </div>

    <?php if (!empty($photos)) { ?>
        <div class="galleryplus-sortbar">
            <span class="galleryplus-sort-label"><?php echo defined('LANG_GALLERYPLUS_SORT') ? LANG_GALLERYPLUS_SORT : 'Сортировка'; ?></span>
            <a class="galleryplus-sort-btn<?php echo $sort === 'new' ? ' active' : ''; ?>" href="<?php echo href_to('galleryplus', 'album', [$album['slug']]) . '.html?sort=new'; ?>"><?php echo defined('LANG_GALLERYPLUS_SORT_NEW') ? LANG_GALLERYPLUS_SORT_NEW : 'Сначала новые'; ?></a>
            <a class="galleryplus-sort-btn<?php echo $sort !== 'new' ? ' active' : ''; ?>" href="<?php echo href_to('galleryplus', 'album', [$album['slug']]) . '.html'; ?>"><?php echo defined('LANG_GALLERYPLUS_SORT_OLD') ? LANG_GALLERYPLUS_SORT_OLD : 'Сначала старые'; ?></a>
        </div>
    <?php } ?>

    <?php if (!empty($locked)) { ?>

        <?php if ($album['privacy'] === 'password') { ?>
            <div class="galleryplus-album-locked">
                <div class="galleryplus-album-locked-icon">&#128274;</div>
                <h2><?php echo LANG_GALLERYPLUS_ALBUM_LOCKED; ?></h2>
                <p><?php echo LANG_GALLERYPLUS_ALBUM_LOCKED_HINT; ?></p>
                <form action="<?php echo href_to('galleryplus', 'album', [$album['slug']]) . '.html'; ?>" method="post" class="galleryplus-album-password-form">
                    <input type="hidden" name="csrf_token" value="<?php echo cmsForm::getCSRFToken(); ?>">
                    <input type="password" name="album_password" class="form-control" placeholder="<?php echo LANG_GALLERYPLUS_ALBUM_PASSWORD; ?>" required>
                    <button type="submit" class="btn btn-primary"><?php echo LANG_SUBMIT; ?></button>
                </form>
            </div>
        <?php } elseif (!empty($view_paid)) { ?>

            <?php if ($photos) { ?>
                <div class="galleryplus-grid" id="galleryplus-grid" data-page="<?php echo $page + 1; ?>" data-has-next="<?php echo $has_next ? '1' : '0'; ?>" data-url="<?php echo $grid_url; ?>" data-is-guest="<?php echo !$user->id ? '1' : '0'; ?>" data-login-url="<?php echo href_to('auth', 'login'); ?>" data-adult-lock="<?php echo !empty($adult_lock) ? '1' : '0'; ?>" data-adult-warn="<?php echo htmlspecialchars(defined('LANG_GALLERYPLUS_ADULT_AGE_WARN') ? LANG_GALLERYPLUS_ADULT_AGE_WARN : 'Контент для взрослых. Укажите дату рождения в профиле', ENT_QUOTES); ?>">
                    <?php foreach ($photos as $photo) {
                        $is_preview = !empty($photo['album_preview']);
                        $title = htmlspecialchars($photo['title'] ?: ($photo['filename'] ?? ''));
                        $is_adult = !empty($photo['is_adult']);
                        if ($is_preview) {
                            $author = htmlspecialchars($photo['user']['nickname'] ?? '');
                            $avatar = $photo['user']['avatar'] ?? '';
                            $obj = htmlspecialchars(json_encode([
                                'id'       => $photo['id'],
                                'url'      => $photo['url'],
                                'src'      => $photo['url_big'],
                                'nocrop'   => !empty($photo['can_original']) ? ($photo['url_nocrop'] ?: '') : '',
                                'thumb'    => $photo['url_thumb'],
                                'title'    => $title,
                                'author'   => $author,
                                'avatar'   => $avatar,
                                'adult'    => $is_adult,
                                'likes'    => $photo['likes_count'] ?? 0,
                                'liked'    => !empty($photo['is_liked']),
                                'favorite' => !empty($photo['is_favorite']),
                                'owner_id' => $photo['user_id'],
                                'comments' => $photo['comments'] ?? 0,
                                'desc'     => $photo['content'] ?? '',
                            ], JSON_UNESCAPED_UNICODE));
                    ?>
                            <div class="galleryplus-item<?php echo $is_adult ? ' galleryplus-item--adult' : ''; ?>" data-object="<?php echo $obj; ?>">
                                <a href="<?php echo $photo['url']; ?>" class="galleryplus-viewer-link">
                                    <img src="<?php echo $photo['url_thumb']; ?>" alt="<?php echo $title; ?>" loading="lazy" width="<?php echo $photo['width'] ?? 0; ?>" height="<?php echo $photo['height'] ?? 0; ?>" class="<?php echo $is_adult ? 'galleryplus-blurred' : ''; ?>">
                                    <?php if ($is_adult) { ?><div class="galleryplus-adult-badge">18+</div><?php } ?>
                                </a>
                            </div>
                        <?php } else { ?>
                            <div class="galleryplus-item galleryplus-item--paid-blur">
                                <a href="#galleryplus-paywall" class="galleryplus-paid-lock">
                                    <img src="<?php echo $photo['url_thumb']; ?>" alt="<?php echo $title; ?>" loading="lazy" width="<?php echo $photo['width'] ?? 0; ?>" height="<?php echo $photo['height'] ?? 0; ?>" class="galleryplus-blurred">
                                    <div class="galleryplus-paid-lock-icon">&#128274;</div>
                                </a>
                            </div>
                        <?php }
                    } ?>
                </div>

                <?php if ($has_next) { ?>
                    <div class="galleryplus-loading" id="galleryplus-loading">
                        <div class="galleryplus-spinner"></div>
                    </div>
                <?php } ?>
            <?php } ?>

            <div class="galleryplus-paywall" id="galleryplus-paywall">
                <div class="galleryplus-paywall-icon">&#128274;</div>
                <h3><?php echo defined('LANG_GALLERYPLUS_BILLING_ALBUM_LOCKED') ? LANG_GALLERYPLUS_BILLING_ALBUM_LOCKED : 'Остальные фото платные'; ?></h3>
                <p><?php echo sprintf(defined('LANG_GALLERYPLUS_BILLING_ALBUM_HINT') ? LANG_GALLERYPLUS_BILLING_ALBUM_HINT : 'Открыто только %1$d из %2$d фото.', $preview_count ?? 0, $album_photo_count ?? 0); ?></p>
                <a href="<?php echo $buy_url; ?>" class="galleryplus-btn galleryplus-buy-btn"><?php echo defined('LANG_GALLERYPLUS_BILLING_BUY_ALBUM') ? LANG_GALLERYPLUS_BILLING_BUY_ALBUM : 'Купить просмотр'; ?> (<?php echo $view_price_spell; ?>)</a>
            </div>

        <?php } else { ?>
            <div class="galleryplus-album-locked">
                <div class="galleryplus-album-locked-icon">&#128274;</div>
                <h2><?php echo LANG_GALLERYPLUS_ALBUM_LOCKED; ?></h2>
                <p><?php echo LANG_GALLERYPLUS_ALBUM_LOCKED_HINT; ?></p>
                <p><a href="<?php echo href_to('auth', 'login'); ?>"><?php echo LANG_LOG_IN; ?></a></p>
            </div>
        <?php } ?>

    <?php } else { ?>

        <?php if ($can_select) { ?>
            <div class="galleryplus-selection-bar" id="galleryplus-selection-bar" style="display:none">
                <label class="galleryplus-select-all-label">
                    <input type="checkbox" id="galleryplus-select-all">
                    <span class="galleryplus-checkbox"></span>
                    <span><?php echo (defined('LANG_GALLERYPLUS_SELECT_ALL') ? LANG_GALLERYPLUS_SELECT_ALL : 'Select all'); ?></span>
                </label>
                <span class="galleryplus-selection-count" id="galleryplus-selection-count"></span>
                <?php if (!empty($user_albums)) { ?>
                <select class="form-control galleryplus-move-select" id="galleryplus-move-album" style="width:auto;display:none;padding:2px 8px;font-size:13px;">
                    <option value=""><?php echo (defined('LANG_GALLERYPLUS_MOVE_TO_ALBUM') ? LANG_GALLERYPLUS_MOVE_TO_ALBUM : 'Переместить в альбом'); ?>...</option>
                    <?php foreach ($user_albums as $ua) { ?>
                        <option value="<?php echo $ua['id']; ?>"><?php html($ua['title']); ?></option>
                    <?php } ?>
                </select>
                <?php } ?>
                <?php if (!empty($use_photo_tags)) { ?>
                <button type="button" class="galleryplus-btn galleryplus-tags-btn" id="galleryplus-tags-btn" style="display:none">
                    &#127991; <?php echo defined('LANG_GALLERYPLUS_ADD_TAGS') ? LANG_GALLERYPLUS_ADD_TAGS : 'Теги'; ?>
                </button>
                <?php } ?>
                <button class="galleryplus-btn galleryplus-delete-btn" id="galleryplus-delete-btn" style="display:none">
                    &#128465; <?php echo (defined('LANG_GALLERYPLUS_DELETE') ? LANG_GALLERYPLUS_DELETE : 'Delete'); ?>
                </button>
            </div>
        <?php } ?>

        <?php if ($can_select && !empty($use_photo_tags)) { ?>
            <div class="galleryplus-tags-panel" id="galleryplus-tags-panel" style="display:none"
                 data-autocomplete="<?php echo href_to('tags', 'autocomplete'); ?>"
                 data-empty-error="<?php echo htmlspecialchars(defined('LANG_GALLERYPLUS_ADD_TAGS_EMPTY') ? LANG_GALLERYPLUS_ADD_TAGS_EMPTY : 'Введите хотя бы один тег'); ?>"
                 data-applied="<?php echo htmlspecialchars(defined('LANG_GALLERYPLUS_ADD_TAGS_APPLIED') ? LANG_GALLERYPLUS_ADD_TAGS_APPLIED : 'Теги добавлены'); ?>"
                 data-error="<?php echo htmlspecialchars(defined('LANG_GALLERYPLUS_ADD_TAGS_ERROR') ? LANG_GALLERYPLUS_ADD_TAGS_ERROR : 'Не удалось добавить теги'); ?>">
                <div class="galleryplus-tagfilter-chips galleryplus-tags-chips" id="galleryplus-tags-chips"></div>
                <div class="galleryplus-tagfilter-field galleryplus-tags-field">
                    <input type="text" id="galleryplus-tags-input" class="galleryplus-tagfilter-input galleryplus-tags-input" autocomplete="off"
                           placeholder="<?php echo defined('LANG_GALLERYPLUS_TAGS_HINT') ? LANG_GALLERYPLUS_TAGS_HINT : 'Ключевые слова через запятую'; ?>">
                    <div class="galleryplus-tagfilter-suggest galleryplus-tags-suggest" id="galleryplus-tags-suggest"></div>
                </div>
                <button type="button" class="galleryplus-btn galleryplus-tags-apply" id="galleryplus-tags-apply"><?php echo defined('LANG_SUBMIT') ? LANG_SUBMIT : 'Применить'; ?></button>
                <button type="button" class="galleryplus-btn galleryplus-tags-cancel" id="galleryplus-tags-cancel"><?php echo defined('LANG_CANCEL') ? LANG_CANCEL : 'Отмена'; ?></button>
            </div>
        <?php } ?>

        <div class="galleryplus-grid<?php echo (!empty($album['privacy']) && $album['privacy'] !== 'public' && empty($is_owner) && empty($share_access)) ? ' galleryplus-grid-blurred' : ''; ?>" id="galleryplus-grid" data-page="<?php echo $page + 1; ?>" data-has-next="<?php echo $has_next ? '1' : '0'; ?>" data-url="<?php echo $grid_url; ?>" data-is-guest="<?php echo !$user->id ? '1' : '0'; ?>" data-login-url="<?php echo href_to('auth', 'login'); ?>" data-adult-lock="<?php echo !empty($adult_lock) ? '1' : '0'; ?>" data-adult-warn="<?php echo htmlspecialchars(defined('LANG_GALLERYPLUS_ADULT_AGE_WARN') ? LANG_GALLERYPLUS_ADULT_AGE_WARN : 'Контент для взрослых. Укажите дату рождения в профиле', ENT_QUOTES); ?>">
            <?php foreach ($photos as $photo) {
                $title = htmlspecialchars($photo['title'] ?: ($photo['filename'] ?? ''));
                $author = htmlspecialchars($photo['user']['nickname'] ?? '');
                $avatar = $photo['user']['avatar'] ?? '';
                $is_adult = !empty($photo['is_adult']);
                $likes_count = $photo['likes_count'] ?? 0;
                $comments_count = $photo['comments'] ?? 0;
                $is_liked = !empty($photo['is_liked']);
                $is_favorite = !empty($photo['is_favorite']);
                $obj = htmlspecialchars(json_encode([
                    'id'       => $photo['id'],
                    'url'      => $photo['url'],
                    'src'      => $photo['url_big'],
                    'nocrop'   => !empty($photo['can_original']) ? ($photo['url_nocrop'] ?: '') : '',
                    'thumb'    => $photo['url_thumb'],
                    'title'    => $title,
                    'author'   => $author,
                    'avatar'   => $avatar,
                    'adult'    => $is_adult,
                    'likes'    => $likes_count,
                    'liked'    => $is_liked,
                    'favorite' => $is_favorite,
                    'owner_id' => $photo['user_id'],
                    'comments' => $comments_count,
                    'desc'     => $photo['content'] ?? '',
                ], JSON_UNESCAPED_UNICODE));
            ?>
                <div class="galleryplus-item<?php echo $is_adult ? ' galleryplus-item--adult' : ''; ?>" data-object="<?php echo $obj; ?>">
                    <button class="galleryplus-fav-btn galleryplus-fav-btn--card<?php echo $is_favorite ? ' favorited' : ''; ?>" data-photo-id="<?php echo $photo['id']; ?>" title="<?php echo defined('LANG_GALLERYPLUS_FAVORITE') ? LANG_GALLERYPLUS_FAVORITE : 'В избранное'; ?>"><?php echo $is_favorite ? '&#9733;' : '&#9734;'; ?></button>
                    <?php if ($can_select) { ?>
                        <label class="galleryplus-checkbox-wrap">
                            <input type="checkbox" class="galleryplus-select-cb" data-id="<?php echo $photo['id']; ?>">
                            <span class="galleryplus-checkbox"></span>
                        </label>
                    <?php } ?>
                    <a href="<?php echo $photo['url']; ?>" class="galleryplus-viewer-link">
                        <img src="<?php echo $photo['url_thumb']; ?>" alt="<?php echo $title; ?>" loading="lazy" width="<?php echo $photo['width'] ?? 0; ?>" height="<?php echo $photo['height'] ?? 0; ?>" class="<?php echo $is_adult ? 'galleryplus-blurred' : ''; ?>">
                        <?php if ($is_adult) { ?><div class="galleryplus-adult-badge">18+</div><?php } ?>
                    </a>
                    <div class="galleryplus-item-overlay">
                        <a href="<?php echo $photo['url']; ?>" class="galleryplus-item-overlay-title"><?php echo $title; ?></a>
                        <div class="galleryplus-item-overlay-bottom">
                            <a href="<?php echo href_to('users', $photo['user']['id']); ?>" class="galleryplus-item-author"><?php echo $author; ?></a>
                            <div class="galleryplus-item-overlay-stats">
                                <span class="galleryplus-item-likes">&#10084; <?php echo $likes_count; ?></span>
                                <span class="galleryplus-item-comments">&#9993; <?php echo $comments_count; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <?php if (!empty($view_paid)) { ?>
            <div class="galleryplus-paywall" id="galleryplus-paywall">
                <div class="galleryplus-paywall-icon">&#128274;</div>
                <h3><?php echo defined('LANG_GALLERYPLUS_BILLING_ALBUM_LOCKED') ? LANG_GALLERYPLUS_BILLING_ALBUM_LOCKED : 'Остальные фото платные'; ?></h3>
                <p><?php echo sprintf(defined('LANG_GALLERYPLUS_BILLING_ALBUM_HINT') ? LANG_GALLERYPLUS_BILLING_ALBUM_HINT : 'Открыты только первые %1$d из %2$d фото.', $preview_count ?? 3, $album_photo_count ?? 0); ?></p>
                <a href="<?php echo $buy_url; ?>" class="galleryplus-btn galleryplus-buy-btn"><?php echo defined('LANG_GALLERYPLUS_BILLING_BUY_ALBUM') ? LANG_GALLERYPLUS_BILLING_BUY_ALBUM : 'Купить просмотр'; ?> (<?php echo $view_price_spell; ?>)</a>
            </div>
        <?php } ?>

        <?php if ($has_next) { ?>
            <div class="galleryplus-loading" id="galleryplus-loading">
                <div class="galleryplus-spinner"></div>
            </div>
        <?php } ?>

    <?php } ?>
</div>

<?php if (!empty($comments_widget)) { ?>
    <div class="galleryplus-comments-block">
        <?php echo $comments_widget; ?>
    </div>
<?php } ?>

<div id="galleryplus-viewer" class="galleryplus-viewer galleryplus-viewer--hide" data-cover="1" data-show-desc="<?php echo !empty($show_lightbox_desc) ? '1' : '0'; ?>" data-truncate-desc="<?php echo !empty($truncate_lightbox_desc) ? '1' : '0'; ?>" data-desc-limit="<?php echo (int)$lightbox_desc_limit; ?>" data-current-user="<?php echo $user->id; ?>">
    <div class="galleryplus-viewer-bg"></div>

    <div class="galleryplus-viewer-top">
        <div class="galleryplus-viewer-top-left"></div>
        <div class="galleryplus-viewer-top-right">
            <button class="galleryplus-viewer-close" title="<?php echo defined('LANG_CLOSE') ? LANG_CLOSE : 'Close'; ?>">&times;</button>
        </div>
    </div>

    <div class="galleryplus-viewer-content">
        <img src="" alt="" class="galleryplus-viewer-img">
    </div>

    <a href="" class="galleryplus-viewer-title" target="_blank">
        <span class="galleryplus-viewer-title-icon"><?php echo string_replace_svg_icons('{regular%share-square}'); ?></span>
        <span class="galleryplus-viewer-title-text"></span>
    </a>

    <div class="galleryplus-viewer-desc">
        <span class="galleryplus-viewer-desc-text"></span>
        <button class="galleryplus-viewer-desc-toggle" style="display:none" data-full-label="<?php echo (defined('LANG_GALLERYPLUS_SHOW_FULL_DESC') ? LANG_GALLERYPLUS_SHOW_FULL_DESC : 'Show full'); ?>" data-collapse-label="<?php echo (defined('LANG_GALLERYPLUS_COLLAPSE_DESC') ? LANG_GALLERYPLUS_COLLAPSE_DESC : 'Collapse'); ?>"><?php echo (defined('LANG_GALLERYPLUS_SHOW_FULL_DESC') ? LANG_GALLERYPLUS_SHOW_FULL_DESC : 'Show full'); ?></button>
    </div>

    <button class="galleryplus-viewer-nav galleryplus-viewer-prev" title="<?php echo (defined('LANG_GALLERYPLUS_PREV') ? LANG_GALLERYPLUS_PREV : 'Previous'); ?>"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg></button>
    <button class="galleryplus-viewer-nav galleryplus-viewer-next" title="<?php echo (defined('LANG_GALLERYPLUS_NEXT') ? LANG_GALLERYPLUS_NEXT : 'Next'); ?>"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg></button>

    <div class="galleryplus-viewer-bottom">
        <div class="galleryplus-viewer-bottom-left">
            <img src="" class="galleryplus-viewer-avatar" alt="">
            <span class="galleryplus-viewer-author"></span>
        </div>
        <div class="galleryplus-viewer-bottom-right">
            <button class="galleryplus-viewer-like" data-target-id="" data-target-type="photo" title="<?php echo (defined('LANG_GALLERYPLUS_LIKE') ? LANG_GALLERYPLUS_LIKE : 'Like'); ?>"><span class="galleryplus-viewer-like-icon"><?php echo string_replace_svg_icons('{solid%heart}'); ?></span> <span class="galleryplus-viewer-like-count">0</span></button>
            <button class="galleryplus-viewer-fav" title="<?php echo defined('LANG_GALLERYPLUS_FAVORITE') ? LANG_GALLERYPLUS_FAVORITE : 'В избранное'; ?>"><span class="galleryplus-viewer-fav-icon"><?php echo string_replace_svg_icons('{regular%star}'); ?></span></button>
            <button class="galleryplus-viewer-comments" title="<?php echo (defined('LANG_GALLERYPLUS_COMMENTS') ? LANG_GALLERYPLUS_COMMENTS : 'Comments'); ?>"><span class="galleryplus-viewer-comments-icon"><?php echo string_replace_svg_icons('{regular%comment-dots}'); ?></span> <span class="galleryplus-viewer-comments-count">0</span></button>
            <button class="galleryplus-viewer-share" title="<?php echo (defined('LANG_GALLERYPLUS_SHARE') ? LANG_GALLERYPLUS_SHARE : 'Поделиться'); ?>"><?php echo string_replace_svg_icons('{solid%share-alt}'); ?></button>
        </div>
    </div>

    <div class="galleryplus-viewer-share-popup">
        <div class="galleryplus-viewer-share-popup-arrow"></div>
        <a class="galleryplus-viewer-share-option" href="#" target="_blank" data-share="pinterest"><svg viewBox="0 0 24 24" width="20" height="20" fill="#e60023"><path d="M12 0C5.373 0 0 5.373 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.936 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.632-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0z"/></svg> Pinterest</a>
        <a class="galleryplus-viewer-share-option" href="#" target="_blank" data-share="vk"><svg viewBox="0 0 24 24" width="20" height="20" fill="#4a76a8"><path d="M15.684 0H8.316C2.755 0 0 2.755 0 8.316v7.368C0 21.245 2.755 24 8.316 24h7.368C21.245 24 24 21.245 24 15.684V8.316C24 2.755 21.245 0 15.684 0zm3.279 16.482h-1.967c-.606 0-.788-.454-.788-.454-1.333-1.667-3.636-3.242-3.636-3.242.06-.03.364-.5.364-.5s1.818-2.879 2.424-4.242c.303-.697.03-.97-.788-.97h-1.97c-.424 0-.666.212-.818.515-.152.364-1.151 2.545-1.151 2.545s-.091.152-.242.152c-.03 0-.152-.061-.152-.061s-1.03-1.243-1.697-2.03c-.212-.272-.545-.485-1.03-.485H7.393c-.424 0-.666.273-.666.515 0 .091.03.181.121.303 1.151 1.818 3.03 3.636 3.03 3.636s.03 0 .03.03c.03 0 .03.03 0 .061-.03 0-.03 0-.03.03-1.03.606-2.06 1.212-2.06 1.212-.212.152-.394.364-.394.788 0 .424.303.788.788.788h1.97c.424 0 .666-.212.666-.212s1.394-.97 1.394-1.09c.03-.03.121-.03.182 0 .03 0 .121.091.121.151 0 .03-.03.061-.03.061s-1.03 1.03-1.515 1.515c-.212.212-.121.364.091.364h.03c.818-.03 1.878-.03 1.878-.03s.576-.03.848.303c.182.212.182.576.182.576s.03.364.121.545c.091.212.333.242.515.242h1.212c.364 0 .606-.182.788-.424.182-.242.182-.606.182-.606s-.03-.97.515-1.151c.545-.182 1.333.97 2.121 1.394.606.333.97.242.97.242l1.636-.03c.333 0 .515-.182.454-.545-.061-.364-.666-1.03-1.151-1.515-.212-.212-.424-.454-.424-.545 0-.03.03-.121.03-.121s1.03-1.454 1.272-2.06c.03-.091.091-.212.091-.394.03-.212-.121-.394-.394-.394z"/></svg> VK</a>
        <a class="galleryplus-viewer-share-option" href="#" target="_blank" data-share="telegram"><svg viewBox="0 0 24 24" width="20" height="20" fill="#0088cc"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.127.087.496.087.496l-1.597 7.53s-.107.44-.607.44a.87.87 0 0 1-.473-.176l-3.148-2.386-1.174 1.09c-.257.227-.436.036-.436.036l.665-3.07s3.365-3.04 3.49-3.15c.125-.11.083-.177.083-.177.005-.112-.173 0-.173 0l-6.46 4.16-1.36-.454s-.497-.176-.548-.48c-.05-.306.46-.47.46-.47l12.232-4.747s.412-.148.412-.14z"/></svg> Telegram</a>
        <button type="button" class="galleryplus-viewer-share-option galleryplus-viewer-copy-link" data-share="copy"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg> <span><?php echo (defined('LANG_GALLERYPLUS_COPY_LINK') ? LANG_GALLERYPLUS_COPY_LINK : 'Copy link'); ?></span></button>
    </div>

    <div class="galleryplus-viewer-comments-overlay">
        <div class="galleryplus-viewer-comments-panel">
            <div class="galleryplus-viewer-comments-header">
                <span><?php echo (defined('LANG_GALLERYPLUS_COMMENTS') ? LANG_GALLERYPLUS_COMMENTS : 'Comments'); ?></span>
                <button class="galleryplus-viewer-comments-close">&times;</button>
            </div>
            <div class="galleryplus-viewer-comments-body">
                <div class="galleryplus-viewer-comments-loading"><?php echo (defined('LANG_LOADING') ? LANG_LOADING : 'Loading...'); ?></div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var loading = false;
    var grid = document.getElementById('galleryplus-grid');
    if (!grid) return;
    var page = parseInt(grid.dataset.page) || 2;
    var hasNext = grid.dataset.hasNext === '1';
    var baseUrl = grid.dataset.url;
    var el = document.getElementById('galleryplus-loading');

    function loadMore() {
        if (loading || !hasNext) return;
        loading = true;
        if (el) el.classList.add('active');

        var xhr = new XMLHttpRequest();
        var sep = (baseUrl.indexOf('?') === -1) ? '?' : '&';
        xhr.open('GET', baseUrl + sep + 'page=' + page, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.html) {
                        grid.insertAdjacentHTML('beforeend', data.html);
                        page = data.page || (page + 1);
                        hasNext = data.has_next || false;
                        grid.dataset.page = page;
                        grid.dataset.hasNext = hasNext ? '1' : '0';
                        if (typeof galleryplusMasonry === 'function') galleryplusMasonry(grid);
                        window.dispatchEvent(new CustomEvent('galleryplus:more-loaded'));
                    }
                } catch(e) {}
            }
            loading = false;
            if (el) el.classList.remove('active');
            if (!hasNext && el) el.style.display = 'none';
        };
        xhr.onerror = function() { loading = false; if (el) el.classList.remove('active'); };
        xhr.send();
    }

    var sentinel = document.createElement('div');
    sentinel.style.height = '1px';
    grid.parentNode.insertBefore(sentinel, grid.nextSibling);

    var observer = new IntersectionObserver(function(entries) {
        if (entries[0].isIntersecting) loadMore();
    }, { rootMargin: '200px' });
    observer.observe(sentinel);

    window.galleryplusLoadMore = loadMore;
})();
</script>

<?php if ($can_select) { ?>
<script>
(function() {
    var bar = document.getElementById('galleryplus-selection-bar');
    if (!bar) return;
    var selectAll = document.getElementById('galleryplus-select-all');
    var countEl = document.getElementById('galleryplus-selection-count');
    var deleteBtn = document.getElementById('galleryplus-delete-btn');
    var tagsBtn = document.getElementById('galleryplus-tags-btn');
    var tagsPanel = document.getElementById('galleryplus-tags-panel');

    function getChecked() { return document.querySelectorAll('.galleryplus-select-cb:checked'); }

    function updateBar() {
        var n = getChecked().length;
        if (n === 0) {
            bar.style.display = 'none';
            document.body.classList.remove('galleryplus-selecting');
            if (tagsPanel) tagsPanel.style.display = 'none';
            return;
        }
        bar.style.display = '';
        document.body.classList.add('galleryplus-selecting');
        countEl.textContent = n;
        deleteBtn.style.display = n > 0 ? '' : 'none';
        if (tagsBtn) tagsBtn.style.display = n > 0 ? '' : 'none';
        var moveSelect = document.getElementById('galleryplus-move-album');
        if (moveSelect) moveSelect.style.display = n > 0 ? '' : 'none';
    }

    bar.addEventListener('change', function(e) {
        if (e.target === selectAll) {
            var cbs = document.querySelectorAll('.galleryplus-select-cb');
            for (var i = 0; i < cbs.length; i++) cbs[i].checked = selectAll.checked;
        }
        updateBar();
    });

    var grid = document.getElementById('galleryplus-grid');
    if (grid) grid.addEventListener('change', function(e) {
        if (e.target.classList.contains('galleryplus-select-cb')) updateBar();
    });

    deleteBtn.addEventListener('click', function() {
        var cbs = getChecked();
        if (!cbs.length) return;
        if (!confirm('<?php echo addslashes((defined('LANG_GALLERYPLUS_CONFIRM_DELETE') ? LANG_GALLERYPLUS_CONFIRM_DELETE : "Delete selected photos?")); ?>')) return;
        var ids = [];
        for (var i = 0; i < cbs.length; i++) ids.push(parseInt(cbs[i].getAttribute('data-id')));
        deleteBtn.disabled = true;
        var fd = new FormData();
        fd.append('action', 'delete_photos');
        fd.append('ids', ids.join(','));
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/galleryplus/save', true);
        xhr.onload = function() {
            deleteBtn.disabled = false;
            if (xhr.status === 200) {
                var r = JSON.parse(xhr.responseText);
                if (r.success) {
                    for (var i = 0; i < cbs.length; i++) {
                        var item = cbs[i].closest('.galleryplus-item');
                        if (item) item.remove();
                    }
                    selectAll.checked = false;
                    updateBar();
                    if (typeof galleryplusMasonry === 'function') galleryplusMasonry(document.getElementById('galleryplus-grid'));
                }
            }
        };
        xhr.send(fd);
    });

    var moveSelect = document.getElementById('galleryplus-move-album');
    if (moveSelect) {
        moveSelect.addEventListener('change', function() {
            var targetAlbumId = parseInt(moveSelect.value);
            if (!targetAlbumId) return;
            var cbs = getChecked();
            if (!cbs.length) return;
            if (!confirm('<?php echo addslashes((defined('LANG_GALLERYPLUS_CONFIRM_MOVE') ? LANG_GALLERYPLUS_CONFIRM_MOVE : "Переместить выбранные фото?")); ?>')) { moveSelect.value = ''; return; }
            var ids = [];
            for (var i = 0; i < cbs.length; i++) ids.push(parseInt(cbs[i].getAttribute('data-id')));
            var fd = new FormData();
            fd.append('action', 'move_photos');
            fd.append('ids', ids.join(','));
            fd.append('new_album_id', targetAlbumId);
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/galleryplus/save', true);
            xhr.onload = function() {
                moveSelect.value = '';
                if (xhr.status === 200) {
                    var r = JSON.parse(xhr.responseText);
                    if (r.success) {
                        for (var i = 0; i < cbs.length; i++) {
                            var item = cbs[i].closest('.galleryplus-item');
                            if (item) item.remove();
                        }
                        selectAll.checked = false;
                        updateBar();
                        if (typeof galleryplusMasonry === 'function') galleryplusMasonry(document.getElementById('galleryplus-grid'));
                    }
                }
            };
            xhr.send(fd);
        });
    }

})();
</script>
<?php } ?>
