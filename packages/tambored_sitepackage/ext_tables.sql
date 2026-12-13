CREATE TABLE pages (
    tx_tambored_sitepackage_sitekey varchar(64) DEFAULT '' NOT NULL
);

CREATE TABLE tt_content (
    tx_tambored_kicker varchar(160) DEFAULT '' NOT NULL,
    tx_tambored_headline_accent varchar(160) DEFAULT '' NOT NULL,
    tx_tambored_primary_label varchar(120) DEFAULT '' NOT NULL,
    tx_tambored_primary_link varchar(512) DEFAULT '' NOT NULL,
    tx_tambored_secondary_label varchar(120) DEFAULT '' NOT NULL,
    tx_tambored_secondary_link varchar(512) DEFAULT '' NOT NULL,
    tx_tambored_coords varchar(80) DEFAULT '' NOT NULL,
    tx_tambored_place varchar(160) DEFAULT '' NOT NULL,
    tx_tambored_anchor varchar(64) DEFAULT '' NOT NULL,
    tx_tambored_surface varchar(24) DEFAULT 'paper' NOT NULL,
    tx_tambored_items int(11) unsigned DEFAULT '0' NOT NULL,
    tx_tambored_show_masthead smallint(5) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_tamboredsitepackage_item (
    uid int(11) unsigned NOT NULL auto_increment,
    sorting int(11) unsigned DEFAULT '0' NOT NULL,
    parent_uid int(11) unsigned DEFAULT '0' NOT NULL,
    parent_table varchar(64) DEFAULT '' NOT NULL,
    parent_field varchar(64) DEFAULT '' NOT NULL,
    title varchar(180) DEFAULT '' NOT NULL,
    subtitle varchar(180) DEFAULT '' NOT NULL,
    body text,
    link varchar(512) DEFAULT '' NOT NULL,
    link_label varchar(80) DEFAULT '' NOT NULL,
    icon varchar(64) DEFAULT '' NOT NULL,
    group_key varchar(48) DEFAULT '' NOT NULL,
    accent_color varchar(24) DEFAULT '' NOT NULL,
    portal_key varchar(32) DEFAULT '' NOT NULL,
    PRIMARY KEY (uid),
    KEY parent (parent_uid, parent_table, parent_field)
);

# Tracks installation decisions independently of edits and Content Recycler.
CREATE TABLE tx_tamboredsitepackage_seed (
    seed_key varchar(120) NOT NULL,
    content_uid int(11) unsigned DEFAULT NULL,
    PRIMARY KEY (seed_key),
    UNIQUE KEY seed_content (content_uid)
);
