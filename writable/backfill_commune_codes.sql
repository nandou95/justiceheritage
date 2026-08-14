BEGIN;

DO $$
BEGIN
    IF (SELECT COALESCE(MAX(commune_id), 0) FROM localite.localite_commune) > 9999 THEN
        RAISE EXCEPTION 'Cannot create four-character commune codes: commune_id exceeds 9999';
    END IF;
END
$$;

UPDATE localite.localite_commune
SET code_commune = LPAD(commune_id::text, 4, '0')
WHERE code_commune IS DISTINCT FROM LPAD(commune_id::text, 4, '0');

COMMIT;

SELECT
    COUNT(*)::int AS total,
    COUNT(code_commune)::int AS coded,
    COUNT(DISTINCT code_commune)::int AS unique_codes,
    COUNT(*) FILTER (WHERE char_length(code_commune) <> 4)::int AS invalid_length
FROM localite.localite_commune;
