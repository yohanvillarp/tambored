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

CREATE TABLE tx_caucereports_intervention (
    report int(11) DEFAULT '0' NOT NULL,
    department int(11) DEFAULT '0' NOT NULL,
    summary text,
    status varchar(32) DEFAULT '' NOT NULL
);
