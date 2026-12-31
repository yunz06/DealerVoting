CREATE TABLE vote_change_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vote_id BIGINT UNSIGNED NOT NULL,
    poll_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    old_option_id BIGINT UNSIGNED NULL,
    new_option_id BIGINT UNSIGNED NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_vote_change_vote_time (vote_id, changed_at),
    KEY idx_vote_change_vote_context (vote_id, poll_id, user_id),
    KEY idx_vote_change_poll_time (poll_id, changed_at),
    KEY idx_vote_change_user_time (user_id, changed_at),
    KEY idx_vote_change_old_option (poll_id, old_option_id),
    KEY idx_vote_change_new_option (poll_id, new_option_id),
    CONSTRAINT fk_vote_change_vote_context FOREIGN KEY (vote_id, poll_id, user_id) REFERENCES votes (id, poll_id, user_id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vote_change_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vote_change_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vote_change_old_option FOREIGN KEY (poll_id, old_option_id) REFERENCES poll_options (poll_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_vote_change_new_option FOREIGN KEY (poll_id, new_option_id) REFERENCES poll_options (poll_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE poll_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    poll_id BIGINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED NOT NULL,
    before_data LONGTEXT NULL,
    after_data LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_poll_revisions_poll_time (poll_id, created_at),
    KEY idx_poll_revisions_actor_time (changed_by, created_at),
    CONSTRAINT fk_poll_revisions_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_poll_revisions_actor FOREIGN KEY (changed_by) REFERENCES users (id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_user_id BIGINT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    before_data LONGTEXT NULL,
    after_data LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_actor_time (actor_user_id, created_at),
    KEY idx_audit_entity_time (entity_type, entity_id, created_at),
    KEY idx_audit_action_time (action, created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
