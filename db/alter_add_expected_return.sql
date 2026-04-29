-- =====================================================
-- Миграция: добавление поля expected_return_at в tool_usage
-- Выполнить ОДИН раз на существующей БД zavod_mashin
-- =====================================================

USE zavod_mashin;

ALTER TABLE tool_usage
    ADD COLUMN expected_return_at DATETIME DEFAULT NULL
    AFTER issued_at;
