-- F6-30h-07-03 · Tax registration assignment editor messages (cs/en).
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO admin_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('tax.registration.title', 'cs', 'Daňové registrace', 'core', 0, NULL, 0),
    ('tax.registration.title', 'en', 'Tax registrations', 'core', 0, NULL, 0),
    ('tax.registration.description', 'cs', 'Ke konceptu lze přiřadit pouze existující registrace. Identifikátor registrace se v administraci nezobrazuje.', 'core', 0, NULL, 0),
    ('tax.registration.description', 'en', 'Only existing registrations can be assigned to a draft. Registration identifiers are never displayed in the admin.', 'core', 0, NULL, 0),
    ('tax.registration.scheme', 'cs', 'Schéma', 'core', 0, NULL, 0),
    ('tax.registration.scheme', 'en', 'Scheme', 'core', 0, NULL, 0),
    ('tax.registration.country', 'cs', 'Země', 'core', 0, NULL, 0),
    ('tax.registration.country', 'en', 'Country', 'core', 0, NULL, 0),
    ('tax.registration.usage', 'cs', 'Účel', 'core', 0, NULL, 0),
    ('tax.registration.usage', 'en', 'Usage', 'core', 0, NULL, 0),
    ('tax.registration.validity', 'cs', 'Platnost', 'core', 0, NULL, 0),
    ('tax.registration.validity', 'en', 'Validity', 'core', 0, NULL, 0),
    ('tax.registration.verification', 'cs', 'Ověření', 'core', 0, NULL, 0),
    ('tax.registration.verification', 'en', 'Verification', 'core', 0, NULL, 0),
    ('tax.registration.public_id', 'cs', 'Veřejné ID', 'core', 0, NULL, 0),
    ('tax.registration.public_id', 'en', 'Public ID', 'core', 0, NULL, 0),
    ('tax.registration.empty', 'cs', 'K této verzi zatím nejsou přiřazeny žádné registrace.', 'core', 0, NULL, 0),
    ('tax.registration.empty', 'en', 'No registrations are assigned to this version yet.', 'core', 0, NULL, 0),
    ('tax.registration.add_title', 'cs', 'Přiřadit registraci', 'core', 0, NULL, 0),
    ('tax.registration.add_title', 'en', 'Assign registration', 'core', 0, NULL, 0),
    ('tax.registration.select', 'cs', 'Registrace', 'core', 0, NULL, 0),
    ('tax.registration.select', 'en', 'Registration', 'core', 0, NULL, 0),
    ('tax.registration.select_prompt', 'cs', 'Vyber registraci', 'core', 0, NULL, 0),
    ('tax.registration.select_prompt', 'en', 'Select a registration', 'core', 0, NULL, 0),
    ('tax.registration.assign', 'cs', 'Přiřadit ke konceptu', 'core', 0, NULL, 0),
    ('tax.registration.assign', 'en', 'Assign to draft', 'core', 0, NULL, 0),
    ('tax.registration.assignment', 'cs', 'Přiřazení', 'core', 0, NULL, 0),
    ('tax.registration.assignment', 'en', 'Assignment', 'core', 0, NULL, 0),
    ('tax.registration.assignment_prompt', 'cs', 'Vyber přiřazení k odebrání', 'core', 0, NULL, 0),
    ('tax.registration.assignment_prompt', 'en', 'Select an assignment to remove', 'core', 0, NULL, 0),
    ('tax.registration.remove_title', 'cs', 'Odebrat registraci', 'core', 0, NULL, 0),
    ('tax.registration.remove_title', 'en', 'Remove registration', 'core', 0, NULL, 0),
    ('tax.registration.unassign', 'cs', 'Odebrat z konceptu', 'core', 0, NULL, 0),
    ('tax.registration.unassign', 'en', 'Remove from draft', 'core', 0, NULL, 0),
    ('tax.registration.assignment_error', 'cs', 'Přiřazení se nepodařilo změnit. Ověř vybranou registraci a stav konceptu.', 'core', 0, NULL, 0),
    ('tax.registration.assignment_error', 'en', 'The assignment could not be changed. Check the selected registration and draft status.', 'core', 0, NULL, 0),
    ('tax.registration.assigned', 'cs', 'Registrace byla přiřazena ke konceptu.', 'core', 0, NULL, 0),
    ('tax.registration.assigned', 'en', 'The registration was assigned to the draft.', 'core', 0, NULL, 0),
    ('tax.registration.unassigned', 'cs', 'Registrace byla z konceptu odebrána.', 'core', 0, NULL, 0),
    ('tax.registration.unassigned', 'en', 'The registration was removed from the draft.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
