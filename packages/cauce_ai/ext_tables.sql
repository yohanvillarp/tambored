CREATE TABLE tx_cauceai_operation (
    operation varchar(64) DEFAULT '' NOT NULL,
    model_name varchar(64) DEFAULT '' NOT NULL,
    run_mode varchar(16) DEFAULT '' NOT NULL,
    status varchar(32) DEFAULT '' NOT NULL,
    schema_name varchar(64) DEFAULT '' NOT NULL,
    provider_requests int unsigned DEFAULT 0 NOT NULL,
    input_tokens int unsigned DEFAULT 0 NOT NULL,
    output_tokens int unsigned DEFAULT 0 NOT NULL,
    input_hash varchar(64) DEFAULT '' NOT NULL,
    response_json mediumtext,
    error_message text,
    subject_table varchar(64) DEFAULT '' NOT NULL,
    subject_uid int(11) DEFAULT '0' NOT NULL
);

CREATE TABLE tx_cauceai_editorial_usage (
    uid int unsigned NOT NULL auto_increment,
    author_uid int unsigned DEFAULT 0 NOT NULL,
    created_at int unsigned DEFAULT 0 NOT NULL,
    provider varchar(20) DEFAULT 'openai' NOT NULL,
    model varchar(100) DEFAULT '' NOT NULL,
    mode varchar(12) DEFAULT '' NOT NULL,
    operation varchar(20) DEFAULT '' NOT NULL,
    outcome varchar(16) DEFAULT 'reserved' NOT NULL,
    input_tokens int unsigned DEFAULT 0 NOT NULL,
    output_tokens int unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (uid),
    KEY usage_time (mode,created_at),
    KEY usage_user (mode,author_uid,operation,created_at)
);
