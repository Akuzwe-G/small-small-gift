@php
    $artwork = str_replace('__GIFT_SCENE_CAPTION__', e($caption), $story['illustrations'][$scene]);
    if (isset($instance)) {
        $artwork = preg_replace_callback('/\bid="([^"]+)"/', fn ($match) => 'id="'.$instance.'-'.$match[1].'"', $artwork);
        $artwork = preg_replace_callback('/aria-labelledby="([^"]+)"/', fn ($match) => 'aria-labelledby="'.$instance.'-'.$match[1].'"', $artwork);
        $artwork = preg_replace_callback('/url\(#([^)]+)\)/', fn ($match) => 'url(#'.$instance.'-'.$match[1].')', $artwork);
    }
@endphp
<div class="illustration-wrap">{!! $artwork !!}</div>
