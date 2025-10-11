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

    print '<form enctype="multipart/form-data" method="POST">
        <p>Здесь вы можете оставить заявку на получение прав учителя.</p>
        <p>Дополнительная информация:</p>
        <textarea style="width: 90%" class="form-control" rows="10" name="info"></textarea>
        <p><button type="submit" class="btn btn-success">Отправить заявку</button></p>
    </form>';
}

function print_send_application()
{
    global $_POST, $DB, $USER;

    if (is_teacher()) {
        print '<div class="alert alert-danger"><p>Вы уже являетесь учителем.</p></div>';
        return;
    }

    $now = time();

    $record = new stdClass();
    $record->user_id = $USER->id;
    $record->info = $_POST["info"];
    $record->submit_time = $now;

    $DB->insert_record('becometeacher', $record);
    print "Ваша заявка успешно отправлена.";
}

function print_list_applications()
{
    global $_POST, $DB, $USER;

    $applications = $DB->get_records('becometeacher');

    if (count($applications) == 0) {
        print '<div class="alert alert-info"><p>Нет активных заявок.</p></div><div><a href="/blocks/teacher_control/teacher_monitor.php"><button class="btn">Назад</button></a></div>';
    } else {
        foreach ($applications as $application) {
            $cur_user = $DB->get_record('user', array('id' => $application->user_id));
            print "<div style='margin-bottom: 20px; border-bottom: 2px solid silver;'>
                <p> От
                    <a href='/user/view.php?id=$cur_user->id'>$cur_user->firstname $cur_user->lastname</a>
                     в " . userdate($application->submit_time, "%d %B %Y (%A) %H:%M:%S") . ":
                </p>
                <p>
                    <span style='width: 95%;' rows='10'>" . htmlspecialchars($application->info) . "</span>
                </p>
                <p>
                    <a href='/blocks/teacher_control/become_teacher.php?id=$application->id&accept=true'>
                        <button class='btn btn-success'>Принять</button>
                    </a>
                    <a href='/blocks/teacher_control/become_teacher.php?id=$application->id&accept=false'>
                        <button class='btn btn-danger'>Отклонить</button>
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
        print '<div class="alert alert-danger">
            <p>Заявка не найдена.</p>
            <a href="/blocks/teacher_control/teacher_monitor.php">
                <button class="btn">Назад</button>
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
        print '<div class="alert alert-success"><p>Заявка принята</p></div>';
    } else {
        $DB->delete_records('becometeacher', array('id' => $application_id));
        print '<div class="alert alert-danger"><p>Заявка отклонена.</p></div>';
    }

    $transaction->allow_commit();

    print '<p><a href="/blocks/teacher_control/become_teacher.php"><button class="btn">Назад</button></a></p>';
}

require_once(dirname(__FILE__) . '/../../config.php');
require_once(dirname(__FILE__) . '/../../mod/bacs/utils.php');
require_once(dirname(__FILE__) . '/../../mod/bacs/locale_utils.php');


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
