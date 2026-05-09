<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CookieWoo {

    private $settings;

    public function __construct() {
        $this->settings = wp_parse_args(
            get_option( 'cookiewoo_settings', array() ),
            cookiewoo_default_settings()
        );
    }

    public function run() {
        // Prioridad 1: inyectar consent defaults y GTM ANTES que cualquier otro script
        add_action( 'wp_head', array( $this, 'inject_consent_defaults' ), 1 );
        add_action( 'wp_head', array( $this, 'inject_gtm_head' ), 2 );
        add_action( 'wp_body_open', array( $this, 'inject_gtm_body' ), 1 );

        // Banner y scripts del frontend
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'wp_footer', array( $this, 'render_banner' ) );

        // AJAX: registrar consentimiento en la DB
        add_action( 'wp_ajax_cookiewoo_log_consent',        array( $this, 'ajax_log_consent' ) );
        add_action( 'wp_ajax_nopriv_cookiewoo_log_consent', array( $this, 'ajax_log_consent' ) );
    }

    public function ajax_log_consent() {
        check_ajax_referer( 'cookiewoo_nonce', 'nonce' );

        CookieWoo_Logger::log( array(
            'uid'         => sanitize_text_field( $_POST['uid'] ?? '' ),
            'analytics'   => (int) ( $_POST['analytics'] ?? 0 ),
            'marketing'   => (int) ( $_POST['marketing'] ?? 0 ),
            'preferences' => (int) ( $_POST['preferences'] ?? 0 ),
            'action'      => sanitize_text_field( $_POST['consent_action'] ?? 'custom' ),
        ) );

        wp_send_json_success();
    }

    /**
     * Inyecta los consent defaults de Google Consent Mode v2 antes de GTM.
     * Esto es obligatorio para cumplir con Consent Mode v2.
     */
    public function inject_consent_defaults() {
        $gtm_id = sanitize_text_field( $this->settings['gtm_id'] );
        if ( empty( $gtm_id ) ) {
            return;
        }
        ?>
        <!-- CookieWoo: Google Consent Mode v2 Defaults -->
        <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}

        // Valores por defecto: todo denegado hasta que el usuario elija
        gtag('consent', 'default', {
            'analytics_storage':     'denied',
            'ad_storage':            'denied',
            'ad_user_data':          'denied',
            'ad_personalization':    'denied',
            'functionality_storage': 'denied',
            'personalization_storage': 'denied',
            'security_storage':      'granted',
            'wait_for_update':       500
        });

        // Redacción de datos de anuncios hasta que haya consentimiento
        gtag('set', 'ads_data_redaction', true);
        gtag('set', 'url_passthrough', false);

        // Si ya existe consentimiento guardado, actualizarlo inmediatamente
        (function() {
            var cookieName = '<?php echo esc_js( COOKIEWOO_COOKIE_NAME ); ?>';
            var match = document.cookie.match(new RegExp('(?:^|; )' + cookieName.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
            if (match) {
                try {
                    var saved = JSON.parse(decodeURIComponent(match[1]));
                    if (saved && saved.version === '2') {
                        gtag('consent', 'update', {
                            'analytics_storage':      saved.analytics  ? 'granted' : 'denied',
                            'ad_storage':             saved.marketing  ? 'granted' : 'denied',
                            'ad_user_data':           saved.marketing  ? 'granted' : 'denied',
                            'ad_personalization':     saved.marketing  ? 'granted' : 'denied',
                            'functionality_storage':  saved.preferences ? 'granted' : 'denied',
                            'personalization_storage':saved.preferences ? 'granted' : 'denied',
                            'security_storage':       'granted'
                        });
                    }
                } catch(e) {}
            }
        })();
        </script>
        <!-- /CookieWoo -->
        <?php
    }

    /**
     * Inyecta el snippet de GTM en <head>.
     */
    public function inject_gtm_head() {
        $gtm_id = sanitize_text_field( $this->settings['gtm_id'] );
        if ( empty( $gtm_id ) ) {
            return;
        }
        ?>
        <!-- Google Tag Manager -->
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','<?php echo esc_js( $gtm_id ); ?>');</script>
        <!-- End Google Tag Manager -->
        <?php
    }

    /**
     * Inyecta el <noscript> de GTM justo después de <body>.
     */
    public function inject_gtm_body() {
        $gtm_id = sanitize_text_field( $this->settings['gtm_id'] );
        if ( empty( $gtm_id ) ) {
            return;
        }
        ?>
        <!-- Google Tag Manager (noscript) -->
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( $gtm_id ); ?>"
        height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        <!-- End Google Tag Manager (noscript) -->
        <?php
    }

    public function enqueue_scripts() {
        wp_enqueue_style(
            'cookiewoo',
            COOKIEWOO_PLUGIN_URL . 'public/cookiewoo.css',
            array(),
            COOKIEWOO_VERSION
        );

        wp_enqueue_script(
            'cookiewoo',
            COOKIEWOO_PLUGIN_URL . 'public/cookiewoo.js',
            array(),
            COOKIEWOO_VERSION,
            true
        );

        wp_localize_script( 'cookiewoo', 'cookiewooConfig', array(
            'cookieName'  => COOKIEWOO_COOKIE_NAME,
            'expiryDays'  => (int) $this->settings['cookie_expiry_days'],
            'accentColor' => sanitize_hex_color( $this->settings['accent_color'] ),
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'cookiewoo_nonce' ),
        ) );
    }

    public function render_banner() {
        $s = $this->settings;
        $privacy_url = esc_url( $s['privacy_policy_url'] );
        $position    = in_array( $s['position'], array( 'bottom', 'top' ), true ) ? $s['position'] : 'bottom';
        ?>
        <div id="cookiewoo-banner" class="cookiewoo-banner cookiewoo-<?php echo esc_attr( $position ); ?>" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Aviso de cookies', 'cookiewoo' ); ?>" style="display:none;">
            <div class="cookiewoo-inner">
                <div class="cookiewoo-text">
                    <strong class="cookiewoo-title"><?php echo esc_html( $s['banner_title'] ); ?></strong>
                    <p class="cookiewoo-desc"><?php echo esc_html( $s['banner_description'] ); ?>
                        <?php if ( $privacy_url ) : ?>
                            <a href="<?php echo $privacy_url; ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Más información', 'cookiewoo' ); ?></a>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="cookiewoo-actions">
                    <button id="cookiewoo-accept-all" class="cookiewoo-btn cookiewoo-btn-primary"><?php echo esc_html( $s['btn_accept_all'] ); ?></button>
                    <button id="cookiewoo-reject-all" class="cookiewoo-btn cookiewoo-btn-secondary"><?php echo esc_html( $s['btn_reject_all'] ); ?></button>
                    <button id="cookiewoo-customize" class="cookiewoo-btn cookiewoo-btn-ghost"><?php echo esc_html( $s['btn_customize'] ); ?></button>
                </div>
            </div>
        </div>

        <!-- Panel de preferencias -->
        <div id="cookiewoo-modal" class="cookiewoo-modal" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Preferencias de cookies', 'cookiewoo' ); ?>" style="display:none;">
            <div class="cookiewoo-modal-box">
                <button class="cookiewoo-modal-close" id="cookiewoo-modal-close" aria-label="<?php esc_attr_e( 'Cerrar', 'cookiewoo' ); ?>">&times;</button>
                <h2><?php esc_html_e( 'Preferencias de cookies', 'cookiewoo' ); ?></h2>
                <p><?php esc_html_e( 'Activa o desactiva cada categoría de cookies. Las cookies necesarias no pueden desactivarse.', 'cookiewoo' ); ?></p>

                <div class="cookiewoo-category">
                    <div class="cookiewoo-category-header">
                        <div>
                            <strong><?php esc_html_e( 'Necesarias', 'cookiewoo' ); ?></strong>
                            <small><?php esc_html_e( 'Esenciales para el funcionamiento del sitio.', 'cookiewoo' ); ?></small>
                        </div>
                        <span class="cookiewoo-badge"><?php esc_html_e( 'Siempre activas', 'cookiewoo' ); ?></span>
                    </div>
                </div>

                <div class="cookiewoo-category">
                    <div class="cookiewoo-category-header">
                        <div>
                            <strong><?php esc_html_e( 'Analíticas', 'cookiewoo' ); ?></strong>
                            <small><?php esc_html_e( 'Nos ayudan a entender cómo se usa el sitio (Google Analytics, etc.).', 'cookiewoo' ); ?></small>
                        </div>
                        <label class="cookiewoo-toggle">
                            <input type="checkbox" id="cookiewoo-pref-analytics" name="analytics">
                            <span class="cookiewoo-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="cookiewoo-category">
                    <div class="cookiewoo-category-header">
                        <div>
                            <strong><?php esc_html_e( 'Marketing', 'cookiewoo' ); ?></strong>
                            <small><?php esc_html_e( 'Publicidad personalizada y remarketing (Google Ads, Meta, etc.).', 'cookiewoo' ); ?></small>
                        </div>
                        <label class="cookiewoo-toggle">
                            <input type="checkbox" id="cookiewoo-pref-marketing" name="marketing">
                            <span class="cookiewoo-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="cookiewoo-category">
                    <div class="cookiewoo-category-header">
                        <div>
                            <strong><?php esc_html_e( 'Preferencias', 'cookiewoo' ); ?></strong>
                            <small><?php esc_html_e( 'Recuerdan tu idioma, región u otras configuraciones personales.', 'cookiewoo' ); ?></small>
                        </div>
                        <label class="cookiewoo-toggle">
                            <input type="checkbox" id="cookiewoo-pref-preferences" name="preferences">
                            <span class="cookiewoo-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="cookiewoo-modal-actions">
                    <button id="cookiewoo-save-prefs" class="cookiewoo-btn cookiewoo-btn-primary"><?php echo esc_html( $s['btn_save_prefs'] ); ?></button>
                    <button id="cookiewoo-modal-accept-all" class="cookiewoo-btn cookiewoo-btn-secondary"><?php echo esc_html( $s['btn_accept_all'] ); ?></button>
                </div>
            </div>
        </div>
        <div id="cookiewoo-overlay" style="display:none;"></div>
        <?php
    }
}
