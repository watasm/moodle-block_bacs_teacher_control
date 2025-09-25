<?php

function is_admin() {
    global $DB, $USER;

    $systemcontext = context_system::instance();
    return has_capability('moodle/course:delete', $systemcontext);
}

function is_teacher() {
    global $DB, $USER;

    $systemcontext = context_system::instance();
    return has_capability('moodle/course:create', $systemcontext);
}

function print_send_form() {
    global $_POST, $DB, $USER;

    print '<form enctype="multipart/form-data" method="POST">
        <p>Здесь вы можете оставить заявку на получение прав учителя.</p>
        <p>Дополнительная информация:</p>
        <textarea style="width: 90%" class="form-control" rows="10" name="info"></textarea>
        <p><button type="submit" class="btn btn-success">Отправить заявку</button></p>
    </form>';
}

function print_send_application() {
    global $_POST, $DB, $USER;

    $now = time();

    $record = new stdClass();
    $record->user_id = $USER->id;
    $record->info = $_POST["info"];
    $record->submit_time = $now;

    $DB->insert_record('becometeacher', $record);
    print "Ваша заявка успешно отправлена.";
}

function print_list_applications() {
    global $_POST, $DB, $USER;

    $applications = $DB->get_records('becometeacher');

    if (count($applications) == 0) {
        print 'Нет активных заявок.';
    } else {
        foreach ($applications as $application) {
            $cur_user = $DB->get_record('user', array('id' => $application->user_id));
            print "<div style='margin-bottom: 20px; border-bottom: 2px solid silver;'>
                <p> От
                    <a href='/user/view.php?id=$cur_user->id'>$cur_user->firstname $cur_user->lastname</a>
                     в ".userdate($application->submit_time,"%d %B %Y (%A) %H:%M:%S").":
                </p>
                <p>
                    <textarea style='width: 95%;' rows='10'>".htmlspecialchars($application->info)."</textarea>
                </p>
                <p>
                    <a href='/becometeacher.php?id=$application->id&accept=true'>
                        <button class='btn btn-success'>Принять</button>
                    </a>
                    <a href='/becometeacher.php?id=$application->id&accept=false'>
                        <button class='btn btn-danger'>Отклонить</button>
                    </a>
                </p>
            </div>";
        }
    }
}

function print_manage_application($application_id) {
    global $_POST, $DB, $USER;

    $application_accept = required_param('accept', PARAM_BOOL);

    $application = $DB->get_record('becometeacher', array('id' => $application_id), '*', MUST_EXIST);

    $transaction = $DB->start_delegated_transaction();

    if ($application_accept) {
        $coursecreator_role = $DB->get_record('role', array('shortname' => 'coursecreator'));
        $systemcontext = context_system::instance();

        $record = new stdClass();
        $record->roleid = $coursecreator_role->id;
        $record->contextid = $systemcontext->id;
        $record->userid = $application->user_id;
        $record->timemodified = time();
        $record->modifierid = $USER->id;
        $record->itemid = 0;
        $record->sortorder = 0;

        $DB->insert_record('role_assignments', $record);
        $DB->delete_records('becometeacher', array('id' => $application_id));
        print 'Заявка принята';
    } else {
        $DB->delete_records('becometeacher', array('id' => $application_id));
        print 'Заявка отклонена.';
    }

    $transaction->allow_commit();

    print '<p><a href="becometeacher.php"><button class="btn">Назад</button></a></p>';
}

require_once(dirname(__FILE__).'/../../config.php');
require_once(dirname(__FILE__).'/../../mod/bacs/utils.php');
require_once(dirname(__FILE__).'/../../mod/bacs/locale_utils.php');


/// Print the page header
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/blocks/teacher_control/becometeacher.php', array());

require_login();
$PAGE->set_title('Стать учителем');
$PAGE->set_heading('Стать учителем');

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
    print "У вас есть права учителя.";
} elseif ($DB->record_exists('becometeacher', array('user_id' => $USER->id))) {
    print "Ваша заявка рассматривается.";
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    print_send_application();
} else {
    print_send_form();
}

echo $OUTPUT->footer();
