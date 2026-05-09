(function () {
    'use strict';

    var cfg = window.cookiewooConfig || {};
    var COOKIE_NAME  = cfg.cookieName  || 'cookiewoo_consent';
    var EXPIRY_DAYS  = cfg.expiryDays  || 365;
    var ACCENT_COLOR = cfg.accentColor || '#2563eb';
    var AJAX_URL     = cfg.ajaxUrl     || '';
    var NONCE        = cfg.nonce       || '';

    // ─── UID ─────────────────────────────────────────────────────────────────

    function generateUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace( /[xy]/g, function (c) {
            var r = Math.random() * 16 | 0;
            return ( c === 'x' ? r : ( r & 0x3 | 0x8 ) ).toString( 16 );
        } );
    }

    // ─── Helpers de cookie ───────────────────────────────────────────────────

    function setCookie( name, value, days ) {
        var expires = new Date();
        expires.setTime( expires.getTime() + days * 24 * 60 * 60 * 1000 );
        document.cookie = name + '=' + encodeURIComponent( JSON.stringify( value ) ) +
            '; expires=' + expires.toUTCString() +
            '; path=/' +
            '; SameSite=Lax' +
            ( location.protocol === 'https:' ? '; Secure' : '' );
    }

    function getCookie( name ) {
        var match = document.cookie.match( new RegExp( '(?:^|; )' + name.replace( /([.$?*|{}()[\]\\/+^])/g, '\\$1' ) + '=([^;]*)' ) );
        if ( ! match ) return null;
        try { return JSON.parse( decodeURIComponent( match[1] ) ); } catch (e) { return null; }
    }

    // ─── Google Consent Mode v2 ──────────────────────────────────────────────

    function grantConsent( prefs ) {
        if ( typeof window.gtag !== 'function' ) return;
        window.gtag( 'consent', 'update', {
            'analytics_storage':       prefs.analytics   ? 'granted' : 'denied',
            'ad_storage':              prefs.marketing   ? 'granted' : 'denied',
            'ad_user_data':            prefs.marketing   ? 'granted' : 'denied',
            'ad_personalization':      prefs.marketing   ? 'granted' : 'denied',
            'functionality_storage':   prefs.preferences ? 'granted' : 'denied',
            'personalization_storage': prefs.preferences ? 'granted' : 'denied',
            'security_storage':        'granted'
        } );

        if ( window.dataLayer ) {
            window.dataLayer.push( {
                event:               'cookiewoo_consent_update',
                consent_analytics:   prefs.analytics   ? 'granted' : 'denied',
                consent_marketing:   prefs.marketing   ? 'granted' : 'denied',
                consent_preferences: prefs.preferences ? 'granted' : 'denied'
            } );
        }
    }

    // ─── Log AJAX ────────────────────────────────────────────────────────────

    function logConsent( prefs, action ) {
        if ( ! AJAX_URL || ! NONCE ) return;
        var body = new URLSearchParams( {
            action:         'cookiewoo_log_consent',
            nonce:          NONCE,
            uid:            prefs.uid,
            analytics:      prefs.analytics   ? 1 : 0,
            marketing:      prefs.marketing   ? 1 : 0,
            preferences:    prefs.preferences ? 1 : 0,
            consent_action: action
        } );
        fetch( AJAX_URL, { method: 'POST', body: body, credentials: 'same-origin' } );
    }

    // ─── Guardar consentimiento ──────────────────────────────────────────────

    function saveConsent( prefs, action ) {
        prefs.version   = '2';
        prefs.timestamp = new Date().toISOString();
        prefs.uid       = generateUID();
        setCookie( COOKIE_NAME, prefs, EXPIRY_DAYS );
        grantConsent( prefs );
        logConsent( prefs, action );
    }

    // ─── UI ──────────────────────────────────────────────────────────────────

    var banner  = document.getElementById( 'cookiewoo-banner' );
    var modal   = document.getElementById( 'cookiewoo-modal' );
    var overlay = document.getElementById( 'cookiewoo-overlay' );

    function showBanner() {
        if ( banner ) {
            banner.style.display = '';
            banner.removeAttribute( 'hidden' );
        }
    }

    function hideBanner() {
        if ( banner ) banner.style.display = 'none';
    }

    function openModal() {
        if ( ! modal || ! overlay ) return;
        var saved = getCookie( COOKIE_NAME ) || {};
        document.getElementById( 'cookiewoo-pref-analytics' ).checked   = !! saved.analytics;
        document.getElementById( 'cookiewoo-pref-marketing' ).checked   = !! saved.marketing;
        document.getElementById( 'cookiewoo-pref-preferences' ).checked = !! saved.preferences;

        modal.style.display   = '';
        overlay.style.display = '';
        modal.removeAttribute( 'hidden' );
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        if ( ! modal || ! overlay ) return;
        modal.style.display   = 'none';
        overlay.style.display = 'none';
        document.body.style.overflow = '';
    }

    // ─── Handlers ────────────────────────────────────────────────────────────

    function acceptAll() {
        saveConsent( { analytics: true, marketing: true, preferences: true }, 'accept_all' );
        hideBanner();
        closeModal();
    }

    function rejectAll() {
        saveConsent( { analytics: false, marketing: false, preferences: false }, 'reject_all' );
        hideBanner();
        closeModal();
    }

    function savePreferences() {
        saveConsent( {
            analytics:   document.getElementById( 'cookiewoo-pref-analytics' ).checked,
            marketing:   document.getElementById( 'cookiewoo-pref-marketing' ).checked,
            preferences: document.getElementById( 'cookiewoo-pref-preferences' ).checked,
        }, 'custom' );
        hideBanner();
        closeModal();
    }

    // ─── Init ────────────────────────────────────────────────────────────────

    document.addEventListener( 'DOMContentLoaded', function () {
        document.documentElement.style.setProperty( '--cookiewoo-accent', ACCENT_COLOR );

        var saved = getCookie( COOKIE_NAME );
        if ( ! saved || saved.version !== '2' ) {
            showBanner();
        }

        var btnAcceptAll = document.getElementById( 'cookiewoo-accept-all' );
        var btnRejectAll = document.getElementById( 'cookiewoo-reject-all' );
        var btnCustomize = document.getElementById( 'cookiewoo-customize' );
        if ( btnAcceptAll ) btnAcceptAll.addEventListener( 'click', acceptAll );
        if ( btnRejectAll ) btnRejectAll.addEventListener( 'click', rejectAll );
        if ( btnCustomize ) btnCustomize.addEventListener( 'click', openModal );

        var btnSavePrefs      = document.getElementById( 'cookiewoo-save-prefs' );
        var btnModalAcceptAll = document.getElementById( 'cookiewoo-modal-accept-all' );
        var btnModalClose     = document.getElementById( 'cookiewoo-modal-close' );
        if ( btnSavePrefs )      btnSavePrefs.addEventListener( 'click', savePreferences );
        if ( btnModalAcceptAll ) btnModalAcceptAll.addEventListener( 'click', acceptAll );
        if ( btnModalClose )     btnModalClose.addEventListener( 'click', closeModal );
        if ( overlay )           overlay.addEventListener( 'click', closeModal );

        document.addEventListener( 'keydown', function (e) {
            if ( e.key === 'Escape' && modal && modal.style.display !== 'none' ) {
                closeModal();
            }
        } );
    } );

    // API pública
    window.CookieWoo = {
        openPreferences: openModal,
        revokeConsent: function () {
            document.cookie = COOKIE_NAME + '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
            showBanner();
        }
    };

})();
