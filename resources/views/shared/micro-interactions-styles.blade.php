<style>
    .app-interactions input,
    .app-interactions select,
    .app-interactions textarea {
        transition: border-color 180ms ease, box-shadow 180ms ease, background-color 180ms ease, opacity 180ms ease, transform 180ms ease;
    }

    .app-interactions input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):focus,
    .app-interactions select:focus,
    .app-interactions textarea:focus {
        outline: none;
        transform: translateY(-1px);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }

    .app-interactions a,
    .app-interactions button {
        transition: color 180ms ease, background-color 180ms ease, border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease;
    }

    .app-interactions a:active,
    .app-interactions button:not(:disabled):active {
        transform: scale(0.985);
    }

    .app-interactions [data-interaction-entry],
    .app-interactions fieldset[data-service-fields]:not([hidden]),
    .app-interactions select[data-area-transition="ready"] {
        animation: siriksa-fade-up 260ms ease-out both;
    }

    .app-interactions select[data-area-transition="loading"] {
        opacity: 0.65;
    }

    .app-interactions [data-character-count] {
        transition: color 180ms ease;
    }

    .app-interactions [data-character-count][data-counter-state="warning"] {
        color: #b45309;
    }

    .app-interactions [data-character-count][data-counter-state="limit"] {
        color: #be123c;
    }

    [data-page-progress] {
        opacity: 0;
        transition: opacity 160ms ease;
    }

    [data-page-progress][data-active="true"] {
        opacity: 1;
    }

    [data-page-progress-fill] {
        transition: width 240ms ease-out;
    }

    @keyframes siriksa-fade-up {
        from {
            opacity: 0;
            transform: translateY(6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .app-interactions input,
        .app-interactions select,
        .app-interactions textarea,
        .app-interactions a,
        .app-interactions button,
        [data-page-progress],
        [data-page-progress-fill] {
            transition: none !important;
        }

        .app-interactions input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):focus,
        .app-interactions select:focus,
        .app-interactions textarea:focus,
        .app-interactions a:active,
        .app-interactions button:not(:disabled):active {
            transform: none !important;
        }

        .app-interactions [data-interaction-entry],
        .app-interactions fieldset[data-service-fields]:not([hidden]),
        .app-interactions select[data-area-transition="ready"] {
            animation: none !important;
        }

        .app-interactions select[data-area-transition="loading"] {
            opacity: 1;
        }
    }
</style>
