<?php
/**
 * Plugin Name: CB User Manager ELITE (v6.3)
 * Description: Database Inspector + SQL Injector for Groups.
 * Version: 6.3
 */

if (!defined('ABSPATH')) exit;

class CB_Manager_Elite_V63 {
    private $opt = 'cb_elite_map_v63';

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('wp_ajax_cb_run_task', [$this, 'handle_task']);
        add_action('wp_ajax_cb_upload_csv', [$this, 'handle_upload']);
        add_action('wp_ajax_cb_inspect_db', [$this, 'inspect_db']);
    }

    public function add_menu() {
        add_menu_page('CB Elite', 'CB Elite', 'manage_options', 'cb-elite', [$this, 'render_ui'], 'dashicons-database-search');
    }

    public function render_ui() {
        ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <div class="wrap mt-4" style="max-width: 1100px;">
            <div class="card shadow">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold">CB Elite v6.3 - SQL Group Inspector</span>
                    <button id="btn-inspect" class="btn btn-info btn-sm fw-bold">1. FETCH GROUP IDs FROM DB</button>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5 border-end">
                            <h6 class="text-muted small fw-bold">2. IMPORT ASSIGNMENTS</h6>
                            <input type="file" id="csv_file" class="form-control form-control-sm mb-3">
                            
                            <div class="alert alert-warning py-2 small">
                                <strong>CSV Requirement:</strong> Use the <u>Name</u> found in the list on the right in your <code>group_name</code> column.
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="dry_run" checked>
                                <label class="form-check-label small fw-bold">DRY RUN (Simulate only)</label>
                            </div>
                            <button id="run-import" class="btn btn-warning w-100 fw-bold">3. EXECUTE SQL INJECTION</button>
                        </div>
                        
                        <div class="col-md-7">
                            <div id="log" class="bg-black text-success p-3 rounded" style="height:500px; overflow:auto; font-family: 'Consolas', monospace; font-size:12px; border: 2px solid #333;">
                                [Console] v6.3 ready. Click "FETCH GROUP IDs" to see available groups.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            const nonce = '<?= wp_create_nonce("cb_63") ?>';
            function writeLog(m, c="#00ff41") { $('#log').append(`<div style="color:${c}">> ${m}</div>`).scrollTop($('#log')[0].scrollHeight); }

            $('#btn-inspect').click(function() {
                writeLog("Scanning database tables...", "#fff");
                $.post(ajaxurl, { action:'cb_inspect_db', nonce:nonce }, (r) => {
                    if(r.success && r.data.length > 0) {
                        writeLog("--- SYSTEM GROUPS FOUND ---", "#ffff00");
                        writeLog("ID | GROUP NAME", "#ffff00");
                        r.data.forEach(g => writeLog(`${g.group_id.padEnd(5)} | ${g.name}`, "#00d4ff"));
                    } else {
                        writeLog("No groups found in the wp_groups_group table!", "#ff4444");
                    }
                });
            });

            $('#run-import').click(function() {
                const file = $('#csv_file').prop('files')[0];
                if(!file) return alert('Please select a CSV file.');
                writeLog("Uploading assignments...", "#fff");
                const fd = new FormData(); fd.append('file', file); fd.append('action', 'cb_upload_csv'); fd.append('nonce', nonce);
                $.ajax({ url: ajaxurl, type:'POST', data:fd, processData:false, contentType:false, success: (r) => {
                    if(r.success) doBatch(r.data.file, 0);
                }});
            });

            function doBatch(file, offset) {
                $.post(ajaxurl, { action:'cb_run_task', file:file, offset:offset, dry:$('#dry_run').is(':checked'), nonce:nonce }, (r) => {
                    if(r.success) {
                        writeLog(r.data.msg);
                        if(r.data.more) doBatch(file, offset + 20);
                        else writeLog("--- IMPORT COMPLETE ---", "#ffff00");
                    }
                });
            }
        });
        </script>
        <?php
    }

    public function inspect_db() {
        check_ajax_referer('cb_63', 'nonce');
        global $wpdb;
        $results = $wpdb->get_results("SELECT group_id, name FROM {$wpdb->prefix}groups_group ORDER BY group_id ASC");
        wp_send_json_success($results);
    }

    public function handle_task() {
        check_ajax_referer('cb_63', 'nonce');
        global $wpdb;
        $file = $_POST['file']; $offset = intval($_POST['offset']); $dry = $_POST['dry'] === 'true';
        
        $handle = fopen($file, "r");
        $headers = fgetcsv($handle);
        for($i=0; $i<$offset; $i++) fgetcsv($handle);
        
        $count = 0; $log_msg = "";
        while (($data = fgetcsv($handle)) !== FALSE && $count < 20) {
            $count++;
            $row = @array_combine($headers, $data);
            $email = trim($row['user_email']);
            $user = get_user_by('email', $email);

            if ($user) {
                // Always update customer code
                if(!$dry) update_user_meta($user->ID, 'customer_code', trim($row['customer_code']));

                // Look up ID based on Name from CSV
                $group_name = trim($row['group_name']);
                $gid = $wpdb->get_var($wpdb->prepare("SELECT group_id FROM {$wpdb->prefix}groups_group WHERE name = %s", $group_name));

                if ($gid) {
                    if (!$dry) {
                        $wpdb->delete($wpdb->prefix . 'groups_user_group', ['user_id' => $user->ID]);
                        $wpdb->insert($wpdb->prefix . 'groups_user_group', ['user_id' => $user->ID, 'group_id' => $gid]);
                    }
                    $log_msg = "User $email -> Linked to $group_name (ID $gid)";
                } else {
                    $log_msg = "Error: Group '$group_name' not found in database.";
                }
            }
        }
        fclose($handle);
        wp_send_json_success(['msg' => $log_msg, 'more' => ($count == 20)]);
    }

    public function handle_upload() {
        check_ajax_referer('cb_63', 'nonce');
        $upload = wp_upload_bits($_FILES['file']['name'], null, file_get_contents($_FILES['file']['tmp_name']));
        wp_send_json_success(['file' => $upload['file']]);
    }
}
new CB_Manager_Elite_V63();