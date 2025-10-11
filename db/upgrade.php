
<?php
defined('MOODLE_INTERNAL') || die;

function xmldb_block_teacher_control_upgrade($oldversion) {
    global $CFG, $DB, $dbman;

    $dbman = $DB->get_manager();

    if ($oldversion <= 2025092500) {
        if(!$dbman->table_exists('becometeacher')) {
        $table = new xmldb_table('becometeacher');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('user_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('info', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('submit_time', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        
        // Добавляем первичный ключ
        $table->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));
        
        // Добавляем внешний ключ
        $table->add_key('fk_user_id', XMLDB_KEY_FOREIGN, array('user_id'), 'user', array('id'));
        $dbman->create_table($table);
        }

        upgrade_block_savepoint(true, 2025101100, 'teacher_control');
    }

    upgrade_block_savepoint(true, 2025101100, 'teacher_control');


}