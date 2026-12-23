<template x-if="uploads.length">
    <ul class="ss-uploads">
        <template x-for="u in uploads" :key="u.id">
            <li :class="{ 'is-error': u.error }">
                <i class="mdi mdi-file-pdf-box"></i>
                <span class="ss-uploads-name" x-text="u.name"></span>
                <span x-show="!u.error" class="ss-progress"><div :style="'width:' + u.progress + '%'"></div></span>
                <span x-show="u.error" class="text-danger" x-text="u.error"></span>
                <button type="button" x-show="u.error" x-on:click="dismiss(u.id)" aria-label="{{ __('Close') }}">&times;</button>
            </li>
        </template>
    </ul>
</template>
