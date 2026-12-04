CREATE TABLE tx_caucereports_territory (
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    active smallint(5) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_caucereports_department (
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL
);

CREATE TABLE tx_caucereports_category (
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    scope varchar(32) DEFAULT '' NOT NULL,
    department int(11) DEFAULT '0' NOT NULL
);

CREATE TABLE tx_caucereports_report (
    public_code varchar(32) DEFAULT '' NOT NULL,
    scope varchar(32) DEFAULT '' NOT NULL,
    territory int(11) DEFAULT '0' NOT NULL,
    category int(11) DEFAULT '0' NOT NULL,
    department int(11) DEFAULT '0' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    description text,
    status varchar(32) DEFAULT '' NOT NULL,
    latitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    longitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    location_consent smallint(5) unsigned DEFAULT '0' NOT NULL,
    ai_proposal mediumtext,
    duplicate_of int(11) DEFAULT '0' NOT NULL,
    self_check smallint(5) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_caucereports_evidence (
    report int(11) DEFAULT '0' NOT NULL,
    role varchar(32) DEFAULT '' NOT NULL,
    sha256 varchar(64) DEFAULT '' NOT NULL,
    mime_type varchar(128) DEFAULT '' NOT NULL,
    file_reference int(11) DEFAULT '0' NOT NULL
);

CREATE TABLE tx_caucereports_status_event (
    report int(11) DEFAULT '0' NOT NULL,
    from_status varchar(32) DEFAULT '' NOT NULL,
    to_status varchar(32) DEFAULT '' NOT NULL,
    actor varchar(32) DEFAULT '' NOT NULL,
    note text
);

CREATE TABLE tx_caucereports_communique (
    uid int(11) unsigned NOT NULL auto_increment,
    pid int(11) DEFAULT '0' NOT NULL,
    tstamp int(11) unsigned DEFAULT '0' NOT NULL,
    crdate int(11) unsigned DEFAULT '0' NOT NULL,
    deleted smallint(5) unsigned DEFAULT '0' NOT NULL,
    report int(11) DEFAULT '0' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    body mediumtext,
    status varchar(16) DEFAULT '' NOT NULL,
    origin varchar(16) DEFAULT '' NOT NULL,
    source_json mediumtext,
    PRIMARY KEY (uid),
    KEY report (report)
);

CREATE TABLE tx_caucereports_intervention (
    report int(11) DEFAULT '0' NOT NULL,
    department int(11) DEFAULT '0' NOT NULL,
    summary text,
    status varchar(32) DEFAULT '' NOT NULL
);

CREATE TABLE tx_caucereports_document (
    uid int(11) unsigned NOT NULL auto_increment,
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    summary text,
    extraction_json mediumtext,
    file_reference int(11) DEFAULT '0' NOT NULL,
    simulated smallint(5) unsigned DEFAULT '1' NOT NULL,
    PRIMARY KEY (uid)
);

CREATE TABLE tx_caucereports_procedure (
    uid int(11) unsigned NOT NULL auto_increment,
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    keywords varchar(255) DEFAULT '' NOT NULL,
    disclaimer text,
    blocks_json mediumtext,
    PRIMARY KEY (uid)
);

CREATE TABLE tx_caucereports_attraction (
    uid int(11) unsigned NOT NULL auto_increment,
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    tag varchar(32) DEFAULT '' NOT NULL,
    slot varchar(64) DEFAULT '' NOT NULL,
    note text,
    latitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    longitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    PRIMARY KEY (uid)
);
