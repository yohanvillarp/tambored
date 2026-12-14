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
    self_check smallint(5) unsigned DEFAULT '0' NOT NULL,
    provenance varchar(16) DEFAULT 'unverified' NOT NULL,
    receipt_digest char(64) DEFAULT NULL,
    submission_fingerprint char(64) DEFAULT '' NOT NULL,
    fe_user int(11) unsigned DEFAULT '0' NOT NULL,
    UNIQUE KEY report_receipt (receipt_digest),
    KEY report_code (public_code),
    KEY report_fe_user (fe_user)
);

CREATE TABLE tx_caucereports_evidence (
    report int(11) DEFAULT '0' NOT NULL,
    role varchar(32) DEFAULT '' NOT NULL,
    sha256 varchar(64) DEFAULT '' NOT NULL,
    visual_hash char(16) DEFAULT '' NOT NULL,
    publicly_visible smallint unsigned DEFAULT 1 NOT NULL,
    mime_type varchar(128) DEFAULT '' NOT NULL,
    file_reference int(11) DEFAULT '0' NOT NULL,
    KEY report_role (report,role)
);

CREATE TABLE tx_caucereports_status_event (
    report int(11) DEFAULT '0' NOT NULL,
    from_status varchar(32) DEFAULT '' NOT NULL,
    to_status varchar(32) DEFAULT '' NOT NULL,
    actor varchar(32) DEFAULT '' NOT NULL,
    note text,
    citizen_message text,
    backend_actor int unsigned DEFAULT 0 NOT NULL,
    KEY report_event (report, uid)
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
    pdf int unsigned DEFAULT 0 NOT NULL,
    annexes int unsigned DEFAULT 0 NOT NULL,
    issuer varchar(255) DEFAULT '' NOT NULL,
    issued_on date DEFAULT NULL,
    topic varchar(255) DEFAULT '' NOT NULL,
    source_url varchar(512) DEFAULT '' NOT NULL,
    document_kind varchar(255) DEFAULT '' NOT NULL,
    findings int unsigned DEFAULT 0 NOT NULL,
    structured_document smallint unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (uid)
);

CREATE TABLE tx_caucereports_procedure (
    uid int(11) unsigned NOT NULL auto_increment,
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    keywords varchar(255) DEFAULT '' NOT NULL,
    disclaimer text,
    blocks_json mediumtext,
    official_url varchar(512) DEFAULT '' NOT NULL,
    guide_sections int unsigned DEFAULT 0 NOT NULL,
    catalog_metadata_initialized smallint unsigned DEFAULT 0 NOT NULL,
    responsible_entity varchar(255) DEFAULT '' NOT NULL,
    source_url varchar(512) DEFAULT '' NOT NULL,
    reviewed_on date DEFAULT NULL,
    restrictions text,
    structured_guide smallint unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (uid)
);

CREATE TABLE tx_caucereports_attraction (
    uid int(11) unsigned NOT NULL auto_increment,
    identifier varchar(64) DEFAULT '' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    tag varchar(32) DEFAULT '' NOT NULL,
    slot varchar(64) DEFAULT '' NOT NULL,
    note text,
    visit_details text,
    official_url varchar(512) DEFAULT '' NOT NULL,
    reviewed_on varchar(10) DEFAULT '' NOT NULL,
    latitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    longitude decimal(10,7) DEFAULT '0.0000000' NOT NULL,
    photos int unsigned DEFAULT 0 NOT NULL,
    catalog_metadata_initialized smallint unsigned DEFAULT 0 NOT NULL,
    initial_photo_seeded smallint unsigned DEFAULT 0 NOT NULL,
    activities text,
    access_details text,
    access_type varchar(12) DEFAULT '' NOT NULL,
    documented_duration varchar(255) DEFAULT '' NOT NULL,
    duration_minutes int unsigned DEFAULT 0 NOT NULL,
    visit_restrictions text,
    PRIMARY KEY (uid)
);

CREATE TABLE tx_caucereports_guidesection (
    uid int unsigned NOT NULL auto_increment,
    PRIMARY KEY (uid),
    sorting int unsigned DEFAULT 0 NOT NULL,
    `procedure` int unsigned DEFAULT 0 NOT NULL,
    kind varchar(20) DEFAULT 'checklist' NOT NULL,
    title varchar(255) DEFAULT '' NOT NULL,
    items int unsigned DEFAULT 0 NOT NULL,
    body text,
    portal varchar(32) DEFAULT '' NOT NULL,
    link_label varchar(255) DEFAULT '' NOT NULL,
    KEY procedure_sort (`procedure`,sorting)
);

CREATE TABLE tx_caucereports_guideitem (
    uid int unsigned NOT NULL auto_increment,
    PRIMARY KEY (uid),
    sorting int unsigned DEFAULT 0 NOT NULL,
    section int unsigned DEFAULT 0 NOT NULL,
    label text,
    KEY section_sort (section,sorting)
);



CREATE TABLE tx_caucereports_finding (
    uid int unsigned NOT NULL auto_increment,
    PRIMARY KEY (uid),
    sorting int unsigned DEFAULT 0 NOT NULL,
    document int unsigned DEFAULT 0 NOT NULL,
    claim text,
    quote text,
    page_number int unsigned DEFAULT 0 NOT NULL,
    verified smallint unsigned DEFAULT 0 NOT NULL,
    KEY document_sort (document,sorting)
);
