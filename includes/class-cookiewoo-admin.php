<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CookieWoo_Admin {

    public function run() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_init', array( $this, 'handle_export' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    public function add_menu() {
        add_options_page(
            'CookieWoo',
            'CookieWoo',
            'manage_options',
            'cookiewoo',
            array( $this, 'render_page' )
        );
    }

    public function handle_export() {
        if (
            isset( $_GET['page'], $_GET['cookiewoo_export'] ) &&
            $_GET['page'] === 'cookiewoo' &&
            $_GET['cookiewoo_export'] === '1' &&
            current_user_can( 'manage_options' ) &&
            check_admin_referer( 'cookiewoo_export_csv' )
        ) {
            CookieWoo_Logger::export_csv();
            exit;
        }
    }

    public function register_settings() {
        register_setting(
            'cookiewoo_settings_group',
            'cookiewoo_settings',
            array( $this, 'sanitize_settings' )
        );
    }

    public function sanitize_settings( $input ) {
        $clean = array();

        $clean['gtm_id']             = sanitize_text_field( $input['gtm_id'] ?? '' );
        $clean['cookie_expiry_days'] = absint( $input['cookie_expiry_days'] ?? 365 );
        $clean['privacy_policy_url'] = esc_url_raw( $input['privacy_policy_url'] ?? '' );
        $clean['banner_title']       = sanitize_text_field( $input['banner_title'] ?? '' );
        $clean['banner_description'] = sanitize_textarea_field( $input['banner_description'] ?? '' );
        $clean['btn_accept_all']     = sanitize_text_field( $input['btn_accept_all'] ?? '' );
        $clean['btn_reject_all']     = sanitize_text_field( $input['btn_reject_all'] ?? '' );
        $clean['btn_customize']      = sanitize_text_field( $input['btn_customize'] ?? '' );
        $clean['btn_save_prefs']     = sanitize_text_field( $input['btn_save_prefs'] ?? '' );
        $clean['position']           = in_array( $input['position'] ?? 'bottom', array( 'bottom', 'top' ), true ) ? $input['position'] : 'bottom';
        $clean['accent_color']       = sanitize_hex_color( $input['accent_color'] ?? '#2563eb' );

        // Validar formato GTM-XXXXXXX
        if ( ! empty( $clean['gtm_id'] ) && ! preg_match( '/^GTM-[A-Z0-9]+$/', $clean['gtm_id'] ) ) {
            add_settings_error( 'cookiewoo_settings', 'invalid_gtm_id', 'El ID de GTM no tiene un formato válido (ej: GTM-XXXXXXX).' );
            $clean['gtm_id'] = '';
        }

        return $clean;
    }

    public function enqueue_scripts( $hook ) {
        if ( 'settings_page_cookiewoo' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script(
            'cookiewoo-admin',
            COOKIEWOO_PLUGIN_URL . 'admin/admin.js',
            array( 'wp-color-picker' ),
            COOKIEWOO_VERSION,
            true
        );
    }

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $s            = wp_parse_args( get_option( 'cookiewoo_settings', array() ), cookiewoo_default_settings() );
        $active_tab   = isset( $_GET['tab'] ) && $_GET['tab'] === 'log' ? 'log' : 'settings';
        $settings_url = admin_url( 'options-general.php?page=cookiewoo&tab=settings' );
        $log_url      = admin_url( 'options-general.php?page=cookiewoo&tab=log' );
        ?>
        <div class="wrap">
            <h1>CookieWoo <span style="font-size:13px;font-weight:400;color:#666;">v<?php echo COOKIEWOO_VERSION; ?></span></h1>

            <nav class="nav-tab-wrapper" style="margin-bottom:20px;">
                <a href="<?php echo esc_url( $settings_url ); ?>" class="nav-tab <?php echo $active_tab === 'settings' ? 'nav-tab-active' : ''; ?>">Ajustes</a>
                <a href="<?php echo esc_url( $log_url ); ?>" class="nav-tab <?php echo $active_tab === 'log' ? 'nav-tab-active' : ''; ?>">
                    Registro de consentimientos
                    <span class="update-plugins" style="margin-left:6px;"><span><?php echo number_format_i18n( CookieWoo_Logger::count() ); ?></span></span>
                </a>
            </nav>

            <?php if ( $active_tab === 'log' ) : ?>
                <?php $this->render_log_tab(); ?>
                <?php return; ?>
            <?php endif; ?>

            <?php settings_errors( 'cookiewoo_settings' ); ?>

            <form method="post" action="options.php">
                <?php settings_fields( 'cookiewoo_settings_group' ); ?>

                <h2 class="title"><?php esc_html_e( 'Google Tag Manager', 'cookiewoo' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="gtm_id">ID del contenedor GTM</label></th>
                        <td>
                            <input type="text" id="gtm_id" name="cookiewoo_settings[gtm_id]"
                                   value="<?php echo esc_attr( $s['gtm_id'] ); ?>"
                                   placeholder="GTM-XXXXXXX" class="regular-text">
                            <p class="description">
                                El plugin inyecta automáticamente GTM y los defaults de <strong>Google Consent Mode v2</strong> antes de que GTM cargue.<br>
                                Si ya tienes GTM instalado de otra forma, deja este campo vacío y el plugin solo gestionará el consentimiento.
                            </p>
                        </td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e( 'Banner', 'cookiewoo' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="banner_title">Título</label></th>
                        <td><input type="text" id="banner_title" name="cookiewoo_settings[banner_title]" value="<?php echo esc_attr( $s['banner_title'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="banner_description">Descripción</label></th>
                        <td><textarea id="banner_description" name="cookiewoo_settings[banner_description]" class="large-text" rows="3"><?php echo esc_textarea( $s['banner_description'] ); ?></textarea></td>
                    </tr>
                    <tr>
                        <th><label for="privacy_policy_url">URL Política de Privacidad</label></th>
                        <td><input type="url" id="privacy_policy_url" name="cookiewoo_settings[privacy_policy_url]" value="<?php echo esc_url( $s['privacy_policy_url'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="position">Posición</label></th>
                        <td>
                            <select id="position" name="cookiewoo_settings[position]">
                                <option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>Abajo</option>
                                <option value="top" <?php selected( $s['position'], 'top' ); ?>>Arriba</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="accent_color">Color de acento</label></th>
                        <td><input type="text" id="accent_color" name="cookiewoo_settings[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>" class="cookiewoo-color-picker"></td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e( 'Textos de botones', 'cookiewoo' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="btn_accept_all">Aceptar todo</label></th>
                        <td><input type="text" id="btn_accept_all" name="cookiewoo_settings[btn_accept_all]" value="<?php echo esc_attr( $s['btn_accept_all'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="btn_reject_all">Rechazar todo</label></th>
                        <td><input type="text" id="btn_reject_all" name="cookiewoo_settings[btn_reject_all]" value="<?php echo esc_attr( $s['btn_reject_all'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="btn_customize">Personalizar</label></th>
                        <td><input type="text" id="btn_customize" name="cookiewoo_settings[btn_customize]" value="<?php echo esc_attr( $s['btn_customize'] ); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="btn_save_prefs">Guardar preferencias</label></th>
                        <td><input type="text" id="btn_save_prefs" name="cookiewoo_settings[btn_save_prefs]" value="<?php echo esc_attr( $s['btn_save_prefs'] ); ?>" class="regular-text"></td>
                    </tr>
                </table>

                <h2 class="title"><?php esc_html_e( 'Avanzado', 'cookiewoo' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th><label for="cookie_expiry_days">Expiración del consentimiento (días)</label></th>
                        <td>
                            <input type="number" id="cookie_expiry_days" name="cookiewoo_settings[cookie_expiry_days]"
                                   value="<?php echo esc_attr( $s['cookie_expiry_days'] ); ?>" min="1" max="730" class="small-text">
                            <p class="description">GDPR recomienda renovar el consentimiento cada 12 meses (365 días).</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button( 'Guardar cambios' ); ?>
            </form>

            <hr>
            <h2><?php esc_html_e( 'Instrucciones de integración', 'cookiewoo' ); ?></h2>
            <div style="background:#fff;border:1px solid #ddd;padding:16px 20px;border-radius:4px;max-width:700px;">
                <h3 style="margin-top:0;">Opción A — Plugin inyecta GTM (recomendado)</h3>
                <ol>
                    <li>Introduce tu ID de GTM arriba (GTM-XXXXXXX).</li>
                    <li>El plugin inyecta automáticamente <code>gtag('consent','default',...)</code> <strong>antes</strong> de GTM.</li>
                    <li>En GTM activa la función <strong>Consent Overview</strong> y marca tus tags con los tipos de consentimiento requeridos.</li>
                </ol>
                <h3>Opción B — GTM ya instalado en el tema</h3>
                <ol>
                    <li>Deja el campo GTM vacío.</li>
                    <li>El plugin igual inyecta los <code>consent defaults</code> con prioridad 1 en <code>wp_head</code>.</li>
                    <li>Asegúrate de que tu código GTM se ejecuta <strong>después</strong> de <code>wp_head</code> para que los defaults ya estén configurados.</li>
                </ol>
            </div>
        </div>
        <?php
    }

    private function render_log_tab() {
        $per_page    = 50;
        $current     = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
        $total       = CookieWoo_Logger::count();
        $logs        = CookieWoo_Logger::get_logs( $current, $per_page );
        $total_pages = (int) ceil( $total / $per_page );

        $export_url = wp_nonce_url(
            admin_url( 'options-general.php?page=cookiewoo&tab=log&cookiewoo_export=1' ),
            'cookiewoo_export_csv'
        );

        $action_labels = array(
            'accept_all' => '<span style="color:#16a34a;font-weight:600;">Aceptó todo</span>',
            'reject_all' => '<span style="color:#dc2626;font-weight:600;">Rechazó todo</span>',
            'custom'     => '<span style="color:#d97706;font-weight:600;">Personalizado</span>',
        );
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <p style="margin:0;color:#666;">
                <?php printf( '<strong>%s</strong> registros totales. Los registros se purgan automáticamente a los 395 días (13 meses).', number_format_i18n( $total ) ); ?>
            </p>
            <a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary">
                ⬇ Exportar CSV
            </a>
        </div>

        <?php if ( empty( $logs ) ) : ?>
            <p style="color:#666;">Aún no hay registros. Aparecerán aquí cuando los visitantes acepten o rechacen las cookies.</p>
        <?php else : ?>
            <table class="widefat striped" style="border-radius:6px;overflow:hidden;">
                <thead>
                    <tr>
                        <th>Fecha (UTC)</th>
                        <th>Consent UID</th>
                        <th>Acción</th>
                        <th style="text-align:center;">Analíticas</th>
                        <th style="text-align:center;">Marketing</th>
                        <th style="text-align:center;">Preferencias</th>
                        <th>IP (hash)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $logs as $row ) :
                        $action_html = $action_labels[ $row->action ] ?? esc_html( $row->action );
                        $yes = '<span style="color:#16a34a;">✓</span>';
                        $no  = '<span style="color:#dc2626;">✗</span>';
                    ?>
                    <tr>
                        <td><?php echo esc_html( $row->created_at ); ?></td>
                        <td><code style="font-size:11px;"><?php echo esc_html( $row->consent_uid ); ?></code></td>
                        <td><?php echo $action_html; ?></td>
                        <td style="text-align:center;"><?php echo $row->analytics   ? $yes : $no; ?></td>
                        <td style="text-align:center;"><?php echo $row->marketing   ? $yes : $no; ?></td>
                        <td style="text-align:center;"><?php echo $row->preferences ? $yes : $no; ?></td>
                        <td><code style="font-size:10px;color:#999;"><?php echo esc_html( substr( $row->ip_hash, 0, 16 ) ); ?>…</code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ( $total_pages > 1 ) :
                $base_url = admin_url( 'options-general.php?page=cookiewoo&tab=log&paged=%#%' );
                echo '<div style="margin-top:16px;">';
                echo paginate_links( array(
                    'base'      => $base_url,
                    'format'    => '',
                    'current'   => $current,
                    'total'     => $total_pages,
                ) );
                echo '</div>';
            endif; ?>
        <?php endif; ?>
        <?php
    }
}
