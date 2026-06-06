ALTER TABLE form_fields
    MODIFY COLUMN field_type
        ENUM('checkbox','radio','text_single','text_multi','date','int','float','time','select_single','select_multiple','combobox')
        NOT NULL;
