-- Clean up unnecessary tables and fields for simplified document signing system

-- Drop unused tables
DROP TABLE IF EXISTS document_participants;
DROP TABLE IF EXISTS document_signatures;

-- Clean up document_signature_fields table - remove participant_id column entirely
ALTER TABLE document_signature_fields DROP COLUMN participant_id;

-- Clean up documents table - remove unused fields
ALTER TABLE documents DROP COLUMN signing_link;

-- Update document_signature_fields table structure for simplified system
-- Keep only what we need: document_id, field_name, position, size, page
ALTER TABLE document_signature_fields 
MODIFY COLUMN field_name VARCHAR(255) NOT NULL COMMENT 'Person name for this signature field';

-- Add a simple signing_link to documents table (regenerate it)
ALTER TABLE documents 
ADD COLUMN signing_link VARCHAR(255) UNIQUE AFTER status;

-- Update existing documents to have signing links
UPDATE documents SET signing_link = CONCAT('doc_', id, '_', HEX(RAND())) WHERE signing_link IS NULL; 