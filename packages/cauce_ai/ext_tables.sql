CREATE TABLE tx_cauceai_operation (
    operation varchar(64) DEFAULT '' NOT NULL,
    model_name varchar(64) DEFAULT '' NOT NULL,
    run_mode varchar(16) DEFAULT '' NOT NULL,
    status varchar(32) DEFAULT '' NOT NULL,
    schema_name varchar(64) DEFAULT '' NOT NULL,
    input_hash varchar(64) DEFAULT '' NOT NULL,
    response_json mediumtext,
    error_message text,
    subject_table varchar(64) DEFAULT '' NOT NULL,
    subject_uid int(11) DEFAULT '0' NOT NULL
);
