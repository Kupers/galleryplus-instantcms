<?php

class onGalleryplusCommentsTargets extends cmsAction {

    public function run() {
        return [
            'name'  => 'galleryplus',
            'types' => [
                'galleryplus:photo' => (defined('LANG_GALLERYPLUS_PHOTO') ? LANG_GALLERYPLUS_PHOTO : 'Photos'),
                'galleryplus:album' => (defined('LANG_GALLERYPLUS_ALBUM') ? LANG_GALLERYPLUS_ALBUM : 'Albums'),
            ]
        ];
    }

}
