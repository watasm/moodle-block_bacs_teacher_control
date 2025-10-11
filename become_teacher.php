<?php

function is_admin()
{
    global $DB, $USER;

    $systemcontext = context_system::instance();
    return has_capability('moodle/course:delete', $systemcontext);
}

function is_teacher()
{
    global $DB, $USER;

    $systemcontext = context_system::instance();
    return has_capability('moodle/course:create', $systemcontext);
}

function print_send_form()
{
    global $_POST, $DB, $USER;

    $description = get_string('application_description', 'block_teacher_control');
    $additional_info = get_string('additional_info', 'block_teacher_control');
    $submit_button = get_string('submit_application', 'block_teacher_control');

    print '<form enctype="multipart/form-data" method="POST">
        <p>' . $description . '</p>
        <p>' . $additional_info . '</p>
        <textarea style="width: 90%" class="form-control" rows="10" name="info"></textarea>
        <p><button type="submit" class="btn btn-success">' . $submit_button . '</button></p>
    </form>';
}

function print_send_application()
{
    global $_POST, $DB, $USER;

    if (is_teacher()) {
        $message = get_string('already_teacher', 'block_teacher_control');
        print '<div class="alert alert-danger"><p>' . $message . '</p></div>';
        return;
    }

    $now = time();

    $record = new stdClass();
    $record->user_id = $USER->id;
    $record->info = $_POST["info"];
    $record->submit_time = $now;

    $DB->insert_record('becometeacher', $record);
    print get_string('application_sent', 'block_teacher_control');
}

function print_list_applications()
{
    global $_POST, $DB, $USER;

    $applications = $DB->get_records('becometeacher');

    if (count($applications) == 0) {
        $no_applications = get_string('no_active_applications', 'block_teacher_control');
        $back_button = get_string('back', 'block_teacher_control');
        print '<div class="alert alert-info"><p>' . $no_applications . '</p></div><div><a href="/blocks/teacher_control/teacher_monitor.php"><button class="btn">' . $back_button . '</button></a></div>';
    } else {
        $from_user = get_string('from_user', 'block_teacher_control');
        $at_time = get_string('at_time', 'block_teacher_control');
        $accept_button = get_string('accept', 'block_teacher_control');
        $reject_button = get_string('reject', 'block_teacher_control');

        foreach ($applications as $application) {
            $cur_user = $DB->get_record('user', array('id' => $application->user_id));
            print "<div style='margin-bottom: 20px; border-bottom: 2px solid silver;'>
                <p> $from_user
                    <a href='/user/view.php?id=$cur_user->id'>$cur_user->firstname $cur_user->lastname</a>
                     $at_time " . userdate($application->submit_time, "%d %B %Y (%A) %H:%M:%S") . ":
                </p>
                <p>
                    <span style='width: 95%;' rows='10'>" . htmlspecialchars($application->info) . "</span>
                </p>
                <p>
                    <a href='/blocks/teacher_control/become_teacher.php?id=$application->id&accept=true'>
                        <button class='btn btn-success'>$accept_button</button>
                    </a>
                    <a href='/blocks/teacher_control/become_teacher.php?id=$application->id&accept=false'>
                        <button class='btn btn-danger'>$reject_button</button>
                    </a>
                </p>
            </div>";
        }
    }
}

function print_manage_application($application_id)
{
    global $_POST, $DB, $USER;

    $application_accept = required_param('accept', PARAM_BOOL);

    try {

        $application = $DB->get_record('becometeacher', array('id' => $application_id), '*', MUST_EXIST);
    } catch (Exception $e) {
        $not_found = get_string('application_not_found', 'block_teacher_control');
        $back_button = get_string('back', 'block_teacher_control');
        print '<div class="alert alert-danger">
            <p>' . $not_found . '</p>
            <a href="/blocks/teacher_control/teacher_monitor.php">
                <button class="btn">' . $back_button . '</button>
            </a>
        </div>';
        return;
    }

    $transaction = $DB->start_delegated_transaction();

    if ($application_accept) {
        $coursecreator_role = $DB->get_record('role', array('shortname' => 'coursecreator'));
        $systemcontext = context_system::instance();

        role_assign($coursecreator_role->id, $application->user_id, $systemcontext->id);
        $DB->delete_records('becometeacher', array('id' => $application_id));
        $accepted = get_string('application_accepted', 'block_teacher_control');
        print '<div class="alert alert-success"><p>' . $accepted . '</p></div>';
    } else {
        $DB->delete_records('becometeacher', array('id' => $application_id));
        $rejected = get_string('application_rejected', 'block_teacher_control');
        print '<div class="alert alert-danger"><p>' . $rejected . '</p></div>';
    }

    $transaction->allow_commit();

    $back_button = get_string('back', 'block_teacher_control');
    print '<p><a href="/blocks/teacher_control/become_teacher.php"><button class="btn">' . $back_button . '</button></a></p>';
}

require_once(dirname(__FILE__) . '/../../config.php');
require_once(dirname(__FILE__) . '/../../mod/bacs/utils.php');
require_once(dirname(__FILE__) . '/../../mod/bacs/locale_utils.php');


/// Print the page header
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/blocks/teacher_control/become_teacher.php', array());

require_login();
$page_title = get_string('become_teacher', 'block_teacher_control');
$PAGE->set_title($page_title);
$PAGE->set_heading($page_title);

// Output starts here
echo $OUTPUT->header();

$PAGE->navbar->ignore_active();
$PAGE->navbar->add('preview', new moodle_url('/a/link/if/you/want/one.php'));
$PAGE->navbar->add('name of thing', new moodle_url('/a/link/if/you/want/one.php'));

$now = time();

if (is_admin()) {
    $application_id = optional_param('id', -1, PARAM_INT);
    if ($application_id > -1) {
        print_manage_application($application_id);
    } else {
        print_list_applications();
    }
} elseif (is_teacher()) {
    print get_string('you_have_teacher_rights', 'block_teacher_control');
} elseif ($DB->record_exists('becometeacher', array('user_id' => $USER->id))) {
    print get_string('application_under_review', 'block_teacher_control');
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    print_send_application();
} else {
    print_send_form();
}

echo $OUTPUT->footer();
