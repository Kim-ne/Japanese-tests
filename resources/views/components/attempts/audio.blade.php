@props(['url', 'label'])

<audio class="d-block mw-100 my-2" controls preload="none" src="{{ $url }}" aria-label="{{ $label }}" x-on:play="pauseOtherAudio($el)">
    Trình duyệt không hỗ trợ phát âm thanh.
</audio>
