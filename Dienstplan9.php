<?php
/*
Plugin Name: Frontend Combined Input/Display Plugin with Password Protection
Description: Stellt ein einzelnes Textfeld im Frontend zur Verfügung, das den aktuell gespeicherten Namen (bezogen auf event, dienst, uhrzeit, nameid) anzeigt und es ermöglicht, den Eintrag zu aktualisieren oder neu zu speichern. Vor dem Speichern muss das Passwort "disco" eingegeben werden. Die Meta-Daten werden dabei nicht ausgegeben.
Version: 1.1
Author: Maximilian Pfannkuch
*/

if ( ! defined('ABSPATH') ) {
    exit; // Direktzugriff verhindern
}

/**
 * Aktivierungsfunktion: Erstellt die Tabelle mit den Spalten:
 * - id, event, dienst, uhrzeit, name, nameid, time.
 * Die Kombination (event, dienst, uhrzeit, nameid) ist eindeutig (über UNIQUE-Key).
 */
function fcip_activate() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'event_entries';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
         id mediumint(9) NOT NULL AUTO_INCREMENT,
         event varchar(255) NOT NULL,
         dienst varchar(100) NOT NULL,
         uhrzeit varchar(50) NOT NULL,
         name text NOT NULL,
         nameid tinyint(2) NOT NULL,
         time datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
         PRIMARY KEY (id),
         UNIQUE KEY unique_entry (event, dienst, uhrzeit, nameid)
    ) $charset_collate;";
    
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}
register_activation_hook(__FILE__, 'fcip_activate');

/**
 * Kombinierter Shortcode [frontend_text]
 *
 * Parameter:
 * - event:   Name der Veranstaltung (z. B. "FidelioFest")
 * - dienst:  Name des Dienstes (z. B. "Bar")
 * - uhrzeit: Zeitangabe (z. B. "15-19")
 * - nameid:  ID des Namensfeldes (zwischen 1 und 5)
 *
 * Beispiel:
 * [frontend_text event="FidelioFest" dienst="Bar" uhrzeit="15-19" nameid="2"]
 *
 * Das Formular zeigt nur ein Textfeld an, das mit dem aktuell gespeicherten Namen vorbefüllt ist.
 * Zusätzlich gibt es ein Passwortfeld. Der Speichervorgang erfolgt nur, wenn in diesem Feld "disco" eingegeben wird.
 */
function fcip_combined_shortcode($atts) {
    $atts = shortcode_atts(array(
       'event'   => 'DefaultEvent',
       'dienst'  => 'DefaultDienst',
       'uhrzeit' => '00-00',
       'nameid'  => 1,
    ), $atts, 'frontend_text');
    
    $event   = sanitize_text_field($atts['event']);
    $dienst  = sanitize_text_field($atts['dienst']);
    $uhrzeit = sanitize_text_field($atts['uhrzeit']);
    $nameid  = intval($atts['nameid']);
    if ($nameid < 1) { $nameid = 1; }
    if ($nameid > 5) { $nameid = 5; }
    
    // Erzeuge einen eindeutigen Identifikator für diese Instanz
    $instance_id = $event . '_' . $dienst . '_' . $uhrzeit . '_' . $nameid;
    
    // Formularverarbeitung: Nur, wenn das Hidden-Feld (fcip_instance) exakt diesem Wert entspricht
    if ($_SERVER['REQUEST_METHOD'] === 'POST' 
       && isset($_POST['fcip_instance']) 
       && $_POST['fcip_instance'] === $instance_id 
       && isset($_POST['fcip_name']) 
       && isset($_POST['fcip_password'])) {
        
        // Passwortprüfung: Das Passwort muss "disco" (kleingeschrieben) sein
        $input_pass = sanitize_text_field($_POST['fcip_password']);
        if ($input_pass !== 'disco') {
            echo '<div style="color: red; font-weight: bold;">Falsches Passwort!</div>';
        } else {
            global $wpdb;
            $table_name = $wpdb->prefix . 'event_entries';
            $name = sanitize_text_field($_POST['fcip_name']);
            
            // Prüfe, ob bereits ein Eintrag für diese Kombination vorliegt:
            $existing_id = $wpdb->get_var($wpdb->prepare(
               "SELECT id FROM $table_name WHERE event = %s AND dienst = %s AND uhrzeit = %s AND nameid = %d",
               $event, $dienst, $uhrzeit, $nameid
            ));
            
            if ($existing_id) {
                $wpdb->update(
                  $table_name,
                  array('name' => $name),
                  array('id' => $existing_id),
                  array('%s'),
                  array('%d')
                );
                echo '<div style="color: green; font-weight: bold;">Eintrag aktualisiert!</div>';
            } else {
                $wpdb->insert(
                  $table_name,
                  array(
                     'event'   => $event,
                     'dienst'  => $dienst,
                     'uhrzeit' => $uhrzeit,
                     'name'    => $name,
                     'nameid'  => $nameid
                  ),
                  array('%s','%s','%s','%s','%d')
                );
                echo '<div style="color: green; font-weight: bold;">Eintrag gespeichert!</div>';
            }
        }
    }
    
    // Lese den aktuell gespeicherten Namen für diese Kombination aus
    global $wpdb;
    $table_name = $wpdb->prefix . 'event_entries';
    $current_name = $wpdb->get_var($wpdb->prepare(
       "SELECT name FROM $table_name WHERE event = %s AND dienst = %s AND uhrzeit = %s AND nameid = %d",
       $event, $dienst, $uhrzeit, $nameid
    ));
    if (!$current_name) { $current_name = ''; }
    
    // Ausgabe des kombinierten Formulars (Meta-Daten werden nicht angezeigt)
    ob_start();
    ?>
    <style>
      .fcip-form { margin: 0; padding: 0; }
      .fcip-form input[type="text"],
      .fcip-form input[type="password"],
      .fcip-form input[type="submit"] {
          vertical-align: middle;
      }
      .fcip-form input[type="text"],
      .fcip-form input[type="password"] {
          margin-right: 10px;
      }
    </style>
    <form class="fcip-form" method="post">
       <input type="hidden" name="fcip_instance" value="<?php echo esc_attr($instance_id); ?>">
       <input type="text" name="fcip_name" value="<?php echo esc_attr($current_name); ?>" placeholder="Vor- und Nachname eingeben">
       <input type="password" name="fcip_password" placeholder="Passwort">
       <input type="submit" value="Speichern">
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('frontend_text', 'fcip_combined_shortcode');
?>
