<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CookieWoo_Logger {

    const TABLE_VERSION = '1';

    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'cookiewoo_log';
    }

    public static function create_table() {
        global $wpdb;
        $table           = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            consent_uid varchar(36) NOT NULL,
            created_at datetime NOT NULL,
            ip_hash varchar(64) NOT NULL,
            analytics tinyint(1) NOT NULL DEFAULT 0,
            marketing tinyint(1) NOT NULL DEFAULT 0,
            preferences tinyint(1) NOT NULL DEFAULT 0,
            action varchar(20) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_uid (consent_uid),
            KEY idx_date (created_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'cookiewoo_db_version', self::TABLE_VERSION );
    }

    /**
     * Registra una decisión de consentimiento.
     * La IP se hashea con SHA-256 + salt de WP — nunca se guarda en texto plano.
     */
    public static function log( array $data ) {
        global $wpdb;

        $ip = '';
        if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) )[0] );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }

        $wpdb->insert(
            self::get_table_name(),
            array(
                'consent_uid' => sanitize_text_field( $data['uid'] ?? '' ),
                'created_at'  => current_time( 'mysql' ),
                'ip_hash'     => hash( 'sha256', $ip . wp_salt( 'auth' ) ),
                'analytics'   => (int) ( $data['analytics'] ?? 0 ),
                'marketing'   => (int) ( $data['marketing'] ?? 0 ),
                'preferences' => (int) ( $data['preferences'] ?? 0 ),
                'action'      => sanitize_text_field( $data['action'] ?? 'custom' ),
            ),
            array( '%s', '%s', '%s', '%d', '%d', '%d', '%s' )
        );
    }

    public static function get_logs( $page = 1, $per_page = 50 ) {
        global $wpdb;
        $table  = self::get_table_name();
        $offset = ( $page - 1 ) * $per_page;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            )
        );
    }

    public static function count() {
        global $wpdb;
        return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::get_table_name() );
    }

    /**
     * Exporta todo el log como CSV. Llama este método y muere.
     */
    public static function export_csv() {
        global $wpdb;
        $table = self::get_table_name();
        $rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=cookiewoo-consent-log-' . date( 'Y-m-d' ) . '.csv' );

        $out = fopen( 'php://output', 'w' );
        fputcsv( $out, array( 'ID', 'Consent UID', 'Fecha (UTC)', 'IP (hash)', 'Analíticas', 'Marketing', 'Preferencias', 'Acción' ) );

        foreach ( $rows as $row ) {
            fputcsv( $out, array(
                $row['id'],
                $row['consent_uid'],
                $row['created_at'],
                $row['ip_hash'],
                $row['analytics']   ? 'sí' : 'no',
                $row['marketing']   ? 'sí' : 'no',
                $row['preferences'] ? 'sí' : 'no',
                $row['action'],
            ) );
        }

        fclose( $out );
    }

    /**
     * Elimina registros con más de $days días (default 395 = ~13 meses GDPR).
     */
    public static function purge_old( $days = 395 ) {
        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                'DELETE FROM ' . self::get_table_name() . ' WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)',
                (int) $days
            )
        );
    }
}
