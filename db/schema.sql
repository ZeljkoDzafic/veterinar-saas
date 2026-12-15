--
-- PostgreSQL database dump
--



SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--

-- *not* creating schema, since initdb creates it


--
-- Name: SCHEMA public; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON SCHEMA public IS '';


--
-- Name: btree_gist; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;


--
-- Name: EXTENSION btree_gist; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION btree_gist IS 'support for indexing common datatypes in GiST';


--
-- Name: citext; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS citext WITH SCHEMA public;


--
-- Name: EXTENSION citext; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION citext IS 'data type for case-insensitive character strings';


--
-- Name: cube; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS cube WITH SCHEMA public;


--
-- Name: EXTENSION cube; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION cube IS 'data type for multidimensional cubes';


--
-- Name: earthdistance; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS earthdistance WITH SCHEMA public;


--
-- Name: EXTENSION earthdistance; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION earthdistance IS 'calculate great-circle distances on the surface of the Earth';


--
-- Name: pgcrypto; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pgcrypto WITH SCHEMA public;


--
-- Name: EXTENSION pgcrypto; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION pgcrypto IS 'cryptographic functions';


--
-- Name: uuid-ossp; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS "uuid-ossp" WITH SCHEMA public;


--
-- Name: EXTENSION "uuid-ossp"; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION "uuid-ossp" IS 'generate universally unique identifiers (UUIDs)';


--
-- Name: absence_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.absence_type AS ENUM (
    'vacation',
    'sick',
    'education',
    'other'
);


--
-- Name: absence_visibility; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.absence_visibility AS ENUM (
    'full',
    'busy_mask_only'
);


--
-- Name: animal_sex; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.animal_sex AS ENUM (
    'male',
    'female',
    'neutered_male',
    'spayed_female',
    'unknown'
);


--
-- Name: animal_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.animal_status AS ENUM (
    'active',
    'inactive',
    'deceased',
    'transferred'
);


--
-- Name: appointment_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.appointment_status AS ENUM (
    'requested',
    'held',
    'confirmed',
    'checked_in',
    'in_progress',
    'completed',
    'cancelled',
    'no_show'
);


--
-- Name: booking_mode; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.booking_mode AS ENUM (
    'direct',
    'indirect',
    'staff_only',
    'emergency',
    'surgery',
    'hospitalization'
);


--
-- Name: clinical_record_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.clinical_record_status AS ENUM (
    'draft',
    'signed',
    'corrected',
    'entered_in_error'
);


--
-- Name: clinical_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.clinical_status AS ENUM (
    'active',
    'resolved',
    'remission'
);


--
-- Name: consent_purpose; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.consent_purpose AS ENUM (
    'clinical_record',
    'vaccinations',
    'medications',
    'lab_results',
    'billing',
    'marketing'
);


--
-- Name: consent_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.consent_status AS ENUM (
    'active',
    'revoked',
    'expired'
);


--
-- Name: emergency_duty_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.emergency_duty_type AS ENUM (
    'day',
    'night',
    'weekend',
    'holiday',
    '24h'
);


--
-- Name: encounter_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.encounter_type AS ENUM (
    'consultation',
    'vaccination',
    'surgery',
    'emergency',
    'hospitalization',
    'recheck',
    'telemedicine',
    'euthanasia'
);


--
-- Name: geocode_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.geocode_status AS ENUM (
    'pending',
    'geocoded',
    'failed',
    'manual'
);


--
-- Name: inventory_item_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.inventory_item_type AS ENUM (
    'medication',
    'vaccine',
    'consumable',
    'controlled_substance',
    'diet',
    'other'
);


--
-- Name: inventory_movement_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.inventory_movement_type AS ENUM (
    'receipt',
    'dispense',
    'administration',
    'waste',
    'adjustment',
    'transfer',
    'return'
);


--
-- Name: license_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.license_status AS ENUM (
    'pending',
    'verified',
    'rejected',
    'expired',
    'suspended'
);


--
-- Name: medication_route; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.medication_route AS ENUM (
    'PO',
    'SC',
    'IM',
    'IV',
    'TOP'
);


--
-- Name: medication_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.medication_status AS ENUM (
    'active',
    'completed',
    'stopped'
);


--
-- Name: organization_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.organization_status AS ENUM (
    'pending',
    'active',
    'suspended',
    'closed'
);


--
-- Name: proficiency_level; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.proficiency_level AS ENUM (
    'native',
    'fluent',
    'professional',
    'basic'
);


--
-- Name: provider_role; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.provider_role AS ENUM (
    'vet',
    'vet_technician',
    'surgeon',
    'anesthesiologist',
    'specialist',
    'reception',
    'manager'
);


--
-- Name: room_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.room_type AS ENUM (
    'exam',
    'surgery',
    'hospitalization',
    'imaging',
    'lab',
    'treatment',
    'isolation',
    'recovery',
    'dental',
    'ultrasound',
    'endoscopy'
);


--
-- Name: service_type; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.service_type AS ENUM (
    'consultation',
    'vaccination',
    'surgery',
    'hospitalization',
    'emergency',
    'imaging',
    'dental',
    'lab',
    'telemedicine',
    'euthanasia'
);


--
-- Name: species_category; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.species_category AS ENUM (
    'companion',
    'equine',
    'livestock',
    'exotic',
    'wildlife'
);


--
-- Name: triage_urgency; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.triage_urgency AS ENUM (
    'emergency',
    'urgent',
    'soon',
    'routine'
);


--
-- Name: vaccination_route; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.vaccination_route AS ENUM (
    'SC',
    'IM',
    'IN',
    'ORAL'
);


--
-- Name: verification_status; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.verification_status AS ENUM (
    'pending',
    'verified',
    'rejected'
);


--
-- Name: app_current_owner_animal_ids(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.app_current_owner_animal_ids() RETURNS SETOF bigint
    LANGUAGE sql STABLE
    AS $$
        SELECT a.id FROM animals a
        WHERE a.deleted_at IS NULL
          AND (a.owner_id = app_current_owner_id()
               OR EXISTS (SELECT 1 FROM owner_animal oa WHERE oa.animal_id = a.id AND oa.owner_id = app_current_owner_id()))
    $$;


--
-- Name: app_current_owner_id(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.app_current_owner_id() RETURNS bigint
    LANGUAGE sql STABLE
    AS $$ SELECT NULLIF(current_setting('app.current_owner_id', true), '')::bigint $$;


--
-- Name: app_current_owner_org_id(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.app_current_owner_org_id() RETURNS bigint
    LANGUAGE sql STABLE
    AS $$ SELECT o.organization_id FROM owners o WHERE o.id = app_current_owner_id() $$;


--
-- Name: ensure_audit_log_partition(date); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.ensure_audit_log_partition(p_month date) RETURNS text
    LANGUAGE plpgsql SECURITY DEFINER
    SET search_path TO 'public', 'pg_temp'
    AS $$
DECLARE
    v_start date := date_trunc('month', p_month)::date;
    v_end   date := (date_trunc('month', p_month) + interval '1 month')::date;
    v_name  text := 'audit_logs_p' || to_char(date_trunc('month', p_month), 'YYYYMM');
    v_role  text;
BEGIN
    IF p_month < date '2000-01-01' OR p_month > date '2100-01-01' THEN
        RAISE EXCEPTION 'audit partition month out of range: %', p_month;
    END IF;
    IF to_regclass('public.' || quote_ident(v_name)) IS NOT NULL THEN
        RETURN v_name;
    END IF;

    EXECUTE format('CREATE TABLE public.%I PARTITION OF public.audit_logs FOR VALUES FROM (%L) TO (%L)', v_name, v_start, v_end);
    EXECUTE format('REVOKE ALL ON public.%I FROM PUBLIC', v_name);
    FOREACH v_role IN ARRAY ARRAY['veterinar_app', 'veterinar_system'] LOOP
        IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = v_role) THEN
            EXECUTE format('REVOKE ALL ON public.%I FROM %I', v_name, v_role);
        END IF;
    END LOOP;
    EXECUTE format('CREATE TRIGGER %I BEFORE TRUNCATE ON public.%I FOR EACH STATEMENT EXECUTE FUNCTION prevent_append_only_mutation()', v_name || '_no_truncate', v_name);

    RETURN v_name;
END
$$;


--
-- Name: prevent_append_only_mutation(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.prevent_append_only_mutation() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    RAISE EXCEPTION '% is append-only', TG_TABLE_NAME USING ERRCODE = 'insufficient_privilege';
END;
$$;


--
-- Name: prevent_audit_logs_mutation(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.prevent_audit_logs_mutation() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
            BEGIN
                RAISE EXCEPTION 'audit_logs is append-only';
            END;
        $$;


--
-- Name: stock_transfers_guard(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.stock_transfers_guard() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
    cur bigint := NULLIF(current_setting('app.current_organization_id', true), '')::bigint;
BEGIN
    IF NEW IS NOT DISTINCT FROM OLD THEN
        RETURN NEW;
    END IF;

    -- sadržaj otpreme se nikad ne mijenja
    IF NEW.organization_id IS DISTINCT FROM OLD.organization_id
        OR NEW.receiver_organization_id IS DISTINCT FROM OLD.receiver_organization_id
        OR NEW.reference IS DISTINCT FROM OLD.reference
        OR NEW.source_warehouse_id IS DISTINCT FROM OLD.source_warehouse_id
        OR NEW.lines IS DISTINCT FROM OLD.lines
        OR NEW.note IS DISTINCT FROM OLD.note
        OR NEW.shipped_by IS DISTINCT FROM OLD.shipped_by
        OR NEW.shipped_at IS DISTINCT FROM OLD.shipped_at THEN
        RAISE EXCEPTION 'stock_transfers: shipment content is immutable' USING ERRCODE = '42501';
    END IF;

    IF cur IS NOT NULL AND cur = OLD.receiver_organization_id THEN
        -- primalac: samo potvrda ili odbijanje otpreme koja je u toku; ne dira polja pošiljaoca
        IF OLD.status <> 'shipped' OR NEW.status NOT IN ('received', 'rejected')
            OR NEW.closed_by IS DISTINCT FROM OLD.closed_by OR NEW.closed_at IS DISTINCT FROM OLD.closed_at THEN
            RAISE EXCEPTION 'stock_transfers: receiver may only receive or reject a shipped transfer' USING ERRCODE = '42501';
        END IF;
    ELSIF cur IS NOT NULL AND cur = OLD.organization_id THEN
        -- pošiljalac: otkazivanje otpreme u toku ili povrat odbijene; ne dira potvrdu prijema
        IF NOT ((OLD.status = 'shipped' AND NEW.status = 'cancelled') OR (OLD.status = 'rejected' AND NEW.status = 'returned'))
            OR NEW.destination_warehouse_id IS DISTINCT FROM OLD.destination_warehouse_id
            OR NEW.received_by IS DISTINCT FROM OLD.received_by
            OR NEW.received_at IS DISTINCT FROM OLD.received_at
            OR NEW.receipt IS DISTINCT FROM OLD.receipt
            OR NEW.receipt_note IS DISTINCT FROM OLD.receipt_note THEN
            RAISE EXCEPTION 'stock_transfers: sender may only cancel a shipped transfer or take back a rejected one' USING ERRCODE = '42501';
        END IF;
    ELSE
        RAISE EXCEPTION 'stock_transfers: update outside a party context' USING ERRCODE = '42501';
    END IF;

    RETURN NEW;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: absences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.absences (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    practitioner_id bigint,
    room_id bigint,
    type character varying(255) NOT NULL,
    visibility character varying(255) DEFAULT 'full'::character varying NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    start_time time(0) without time zone,
    end_time time(0) without time zone,
    reason character varying(255),
    is_recurring boolean DEFAULT false NOT NULL,
    recurrence_rule json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT absences_type_check CHECK (((type)::text = ANY ((ARRAY['vacation'::character varying, 'sick'::character varying, 'education'::character varying, 'other'::character varying])::text[]))),
    CONSTRAINT absences_visibility_check CHECK (((visibility)::text = ANY ((ARRAY['full'::character varying, 'busy_mask_only'::character varying])::text[])))
);

ALTER TABLE ONLY public.absences FORCE ROW LEVEL SECURITY;


--
-- Name: absences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.absences_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: absences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.absences_id_seq OWNED BY public.absences.id;


--
-- Name: ai_usage_daily; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ai_usage_daily (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    day date NOT NULL,
    requests integer DEFAULT 0 NOT NULL,
    generated integer DEFAULT 0 NOT NULL,
    rejected integer DEFAULT 0 NOT NULL,
    failed integer DEFAULT 0 NOT NULL,
    input_chars bigint DEFAULT '0'::bigint NOT NULL,
    output_chars bigint DEFAULT '0'::bigint NOT NULL,
    input_tokens bigint DEFAULT '0'::bigint NOT NULL,
    output_tokens bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.ai_usage_daily FORCE ROW LEVEL SECURITY;


--
-- Name: ai_usage_daily_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ai_usage_daily_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ai_usage_daily_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ai_usage_daily_id_seq OWNED BY public.ai_usage_daily.id;


--
-- Name: anesthesia_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.anesthesia_records (
    id bigint NOT NULL,
    clinical_record_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    anesthetist_id bigint NOT NULL,
    surgeon_id bigint,
    asa_class character varying(255),
    premedication text,
    induction text,
    maintenance text,
    ventilation json,
    monitoring json,
    drugs_administered json,
    fluids_administered json,
    complications json,
    recovery json,
    started_at timestamp(0) without time zone NOT NULL,
    ended_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT anesthesia_records_asa_class_check CHECK (((asa_class)::text = ANY ((ARRAY['I'::character varying, 'II'::character varying, 'III'::character varying, 'IV'::character varying, 'V'::character varying, 'VI'::character varying])::text[])))
);

ALTER TABLE ONLY public.anesthesia_records FORCE ROW LEVEL SECURITY;


--
-- Name: anesthesia_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.anesthesia_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: anesthesia_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.anesthesia_records_id_seq OWNED BY public.anesthesia_records.id;


--
-- Name: animal_allergies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_allergies (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    allergen character varying(150) NOT NULL,
    reaction character varying(255),
    severity character varying(16) DEFAULT 'moderate'::character varying NOT NULL,
    noted_at date,
    resolved_at timestamp(0) without time zone,
    recorded_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT animal_allergies_severity_check CHECK (((severity)::text = ANY ((ARRAY['mild'::character varying, 'moderate'::character varying, 'severe'::character varying])::text[])))
);

ALTER TABLE ONLY public.animal_allergies FORCE ROW LEVEL SECURITY;


--
-- Name: animal_allergies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_allergies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_allergies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_allergies_id_seq OWNED BY public.animal_allergies.id;


--
-- Name: animal_identities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_identities (
    id bigint NOT NULL,
    animal_id bigint NOT NULL,
    identity_type character varying(255) NOT NULL,
    identity_value character varying(255) NOT NULL,
    issuing_authority character varying(255),
    country_code character varying(2),
    issued_at date,
    expires_at date,
    verification_status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    verification_data json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT animal_identities_verification_status_check CHECK (((verification_status)::text = ANY ((ARRAY['pending'::character varying, 'verified'::character varying, 'rejected'::character varying])::text[])))
);

ALTER TABLE ONLY public.animal_identities FORCE ROW LEVEL SECURITY;


--
-- Name: animal_identities_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_identities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_identities_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_identities_id_seq OWNED BY public.animal_identities.id;


--
-- Name: animal_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_locales (
    id bigint NOT NULL,
    animal_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text
);

ALTER TABLE ONLY public.animal_locales FORCE ROW LEVEL SECURITY;


--
-- Name: animal_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_locales_id_seq OWNED BY public.animal_locales.id;


--
-- Name: animal_owner_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_owner_profiles (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    display_name character varying(80),
    owner_notes text,
    contact_preferences jsonb,
    photo_path character varying(255),
    photo_updated_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.animal_owner_profiles FORCE ROW LEVEL SECURITY;


--
-- Name: animal_owner_profiles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_owner_profiles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_owner_profiles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_owner_profiles_id_seq OWNED BY public.animal_owner_profiles.id;


--
-- Name: animal_public_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_public_profiles (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    token_hash character varying(64) NOT NULL,
    token text NOT NULL,
    is_enabled boolean DEFAULT true NOT NULL,
    show_name boolean DEFAULT false NOT NULL,
    show_microchip boolean DEFAULT false NOT NULL,
    rotated_at timestamp(0) without time zone,
    disabled_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.animal_public_profiles FORCE ROW LEVEL SECURITY;


--
-- Name: animal_public_profiles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_public_profiles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_public_profiles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_public_profiles_id_seq OWNED BY public.animal_public_profiles.id;


--
-- Name: animal_weights; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animal_weights (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    weight_kg numeric(6,2) NOT NULL,
    measured_at date NOT NULL,
    recorded_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT animal_weights_positive_check CHECK (((weight_kg > (0)::numeric) AND (weight_kg < (10000)::numeric)))
);

ALTER TABLE ONLY public.animal_weights FORCE ROW LEVEL SECURITY;


--
-- Name: animal_weights_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animal_weights_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animal_weights_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animal_weights_id_seq OWNED BY public.animal_weights.id;


--
-- Name: animals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.animals (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    species_id bigint NOT NULL,
    breed_id bigint,
    name character varying(255) NOT NULL,
    microchip character varying(255),
    passport_number character varying(255),
    sex character varying(255) NOT NULL,
    date_of_birth date,
    date_of_death date,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    weight_kg numeric(6,2),
    weight_date date,
    color character varying(255),
    markings json,
    photos json,
    vital_ranges_override json,
    is_sterilized boolean DEFAULT false NOT NULL,
    sterilized_at date,
    medical_alerts json,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT animals_sex_check CHECK (((sex)::text = ANY ((ARRAY['male'::character varying, 'female'::character varying, 'neutered_male'::character varying, 'spayed_female'::character varying, 'unknown'::character varying])::text[]))),
    CONSTRAINT animals_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'inactive'::character varying, 'deceased'::character varying, 'transferred'::character varying])::text[])))
);

ALTER TABLE ONLY public.animals FORCE ROW LEVEL SECURITY;


--
-- Name: animals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.animals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: animals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.animals_id_seq OWNED BY public.animals.id;


--
-- Name: api_keys; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.api_keys (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    name character varying(80) NOT NULL,
    prefix character varying(8) NOT NULL,
    key_hash character(64) NOT NULL,
    scopes json NOT NULL,
    rate_limit_per_minute smallint DEFAULT '60'::smallint NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    last_used_at timestamp(0) without time zone,
    revoked_at timestamp(0) without time zone,
    created_by_user_id bigint,
    rotated_from_id bigint,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT api_keys_rate_limit_check CHECK (((rate_limit_per_minute >= 1) AND (rate_limit_per_minute <= 600)))
);

ALTER TABLE ONLY public.api_keys FORCE ROW LEVEL SECURITY;


--
-- Name: api_keys_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.api_keys_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: api_keys_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.api_keys_id_seq OWNED BY public.api_keys.id;


--
-- Name: appointment_deposits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.appointment_deposits (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    appointment_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    service_id bigint,
    amount numeric(12,2) NOT NULL,
    currency character(3) DEFAULT 'BAM'::bpchar NOT NULL,
    status character varying(16) DEFAULT 'pending'::character varying NOT NULL,
    due_at timestamp(0) without time zone NOT NULL,
    refund_deadline_at timestamp(0) without time zone,
    forfeit_on_no_show boolean DEFAULT true NOT NULL,
    paid_at timestamp(0) without time zone,
    payment_method character varying(20),
    provider character varying(30),
    provider_reference character varying(120),
    refund_amount numeric(12,2),
    refunded_at timestamp(0) without time zone,
    forfeited_at timestamp(0) without time zone,
    resolution character varying(30),
    applied_invoice_id bigint,
    recorded_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT appointment_deposits_amount_check CHECK ((amount > (0)::numeric)),
    CONSTRAINT appointment_deposits_payment_method_check CHECK (((payment_method IS NULL) OR ((payment_method)::text = ANY ((ARRAY['cash'::character varying, 'card'::character varying, 'bank_transfer'::character varying, 'online'::character varying, 'other'::character varying])::text[])))),
    CONSTRAINT appointment_deposits_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'paid'::character varying, 'applied'::character varying, 'refund_pending'::character varying, 'refunded'::character varying, 'forfeited'::character varying, 'expired'::character varying, 'cancelled'::character varying])::text[])))
);

ALTER TABLE ONLY public.appointment_deposits FORCE ROW LEVEL SECURITY;


--
-- Name: appointment_deposits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.appointment_deposits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: appointment_deposits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.appointment_deposits_id_seq OWNED BY public.appointment_deposits.id;


--
-- Name: appointment_resources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.appointment_resources (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    appointment_id bigint NOT NULL,
    resource_type character varying(255) NOT NULL,
    resource_id bigint NOT NULL,
    starts_at timestamp(0) with time zone NOT NULL,
    ends_at timestamp(0) with time zone NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT appointment_resources_resource_type_check CHECK (((resource_type)::text = ANY ((ARRAY['practitioner'::character varying, 'anesthesiologist'::character varying, 'room'::character varying])::text[])))
);

ALTER TABLE ONLY public.appointment_resources FORCE ROW LEVEL SECURITY;


--
-- Name: appointment_resources_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.appointment_resources_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: appointment_resources_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.appointment_resources_id_seq OWNED BY public.appointment_resources.id;


--
-- Name: appointments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.appointments (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    service_id bigint NOT NULL,
    practitioner_id bigint,
    room_id bigint,
    status character varying(255) DEFAULT 'requested'::character varying NOT NULL,
    booking_mode character varying(255) NOT NULL,
    starts_at timestamp(0) without time zone NOT NULL,
    ends_at timestamp(0) without time zone NOT NULL,
    duration_minutes integer NOT NULL,
    buffer_before_minutes integer DEFAULT 5 NOT NULL,
    buffer_after_minutes integer DEFAULT 5 NOT NULL,
    reason text,
    triage json,
    created_by bigint,
    confirmed_by bigint,
    confirmed_at timestamp(0) without time zone,
    checked_in_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    cancellation_reason text,
    is_recurring boolean DEFAULT false NOT NULL,
    recurrence_rule_id bigint,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT appointments_booking_mode_check CHECK (((booking_mode)::text = ANY ((ARRAY['direct'::character varying, 'indirect'::character varying, 'staff_only'::character varying, 'emergency'::character varying, 'surgery'::character varying, 'hospitalization'::character varying])::text[]))),
    CONSTRAINT appointments_status_check CHECK (((status)::text = ANY (ARRAY['requested'::text, 'held'::text, 'confirmed'::text, 'checked_in'::text, 'in_progress'::text, 'completed'::text, 'cancelled'::text, 'no_show'::text, 'slot_exceeded'::text, 'cancelled_justified'::text, 'cancelled_by_vet'::text])))
);

ALTER TABLE ONLY public.appointments FORCE ROW LEVEL SECURITY;


--
-- Name: appointments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.appointments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: appointments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.appointments_id_seq OWNED BY public.appointments.id;


--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs (
    id bigint NOT NULL,
    organization_id bigint,
    event_type character varying(255) NOT NULL,
    entity_type character varying(255) NOT NULL,
    entity_id bigint,
    user_id bigint,
    ip_address character varying(255),
    user_agent character varying(255),
    old_values json,
    new_values json,
    metadata json,
    correlation_id character varying(255),
    session_id character varying(255),
    occurred_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
)
PARTITION BY RANGE (occurred_at);

ALTER TABLE ONLY public.audit_logs FORCE ROW LEVEL SECURITY;


--
-- Name: audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;


--
-- Name: audit_logs_default; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs_default (
    id bigint DEFAULT nextval('public.audit_logs_id_seq'::regclass) NOT NULL,
    organization_id bigint,
    event_type character varying(255) NOT NULL,
    entity_type character varying(255) NOT NULL,
    entity_id bigint,
    user_id bigint,
    ip_address character varying(255),
    user_agent character varying(255),
    old_values json,
    new_values json,
    metadata json,
    correlation_id character varying(255),
    session_id character varying(255),
    occurred_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: breeds; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.breeds (
    id bigint NOT NULL,
    species_id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name json,
    vital_ranges_override json,
    common_conditions json,
    avg_weight_kg_min integer,
    avg_weight_kg_max integer,
    lifespan_years_min integer,
    lifespan_years_max integer,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.breeds FORCE ROW LEVEL SECURITY;


--
-- Name: breeds_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.breeds_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: breeds_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.breeds_id_seq OWNED BY public.breeds.id;


--
-- Name: channel_webhook_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.channel_webhook_events (
    id bigint NOT NULL,
    channel character varying(20) NOT NULL,
    event_id character varying(120) NOT NULL,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);

ALTER TABLE ONLY public.channel_webhook_events FORCE ROW LEVEL SECURITY;


--
-- Name: channel_webhook_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.channel_webhook_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: channel_webhook_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.channel_webhook_events_id_seq OWNED BY public.channel_webhook_events.id;


--
-- Name: clinical_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.clinical_records (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    encounter_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    author_id bigint NOT NULL,
    record_type character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    subjective text,
    objective text,
    assessment text,
    plan text,
    structured_data json,
    attachments json,
    signed_at timestamp(0) without time zone,
    signed_by bigint,
    signature_hash character varying(255),
    version integer DEFAULT 1 NOT NULL,
    previous_version_id bigint,
    correction_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT clinical_records_record_type_check CHECK (((record_type)::text = ANY ((ARRAY['soap'::character varying, 'anesthesia'::character varying, 'surgery'::character varying, 'hospitalization'::character varying, 'discharge'::character varying, 'referral'::character varying, 'certificate'::character varying, 'prescription'::character varying])::text[]))),
    CONSTRAINT clinical_records_status_check CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'signed'::character varying, 'corrected'::character varying, 'entered_in_error'::character varying])::text[])))
);

ALTER TABLE ONLY public.clinical_records FORCE ROW LEVEL SECURITY;


--
-- Name: clinical_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.clinical_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: clinical_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.clinical_records_id_seq OWNED BY public.clinical_records.id;


--
-- Name: consent_audit_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.consent_audit_log (
    id bigint NOT NULL,
    consent_id bigint NOT NULL,
    action character varying(255) NOT NULL,
    old_values json,
    new_values json,
    changed_by bigint,
    ip_address character varying(255),
    user_agent character varying(255),
    changed_at timestamp(0) without time zone NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.consent_audit_log FORCE ROW LEVEL SECURITY;


--
-- Name: consent_audit_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.consent_audit_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: consent_audit_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.consent_audit_log_id_seq OWNED BY public.consent_audit_log.id;


--
-- Name: consents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.consents (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint,
    purpose character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    scope json,
    granted_to json,
    granted_at timestamp(0) without time zone NOT NULL,
    expires_at timestamp(0) without time zone,
    revoked_at timestamp(0) without time zone,
    revocation_reason text,
    granted_by bigint,
    consent_form_version character varying(255),
    signature_hash character varying(255),
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT consents_purpose_check CHECK (((purpose)::text = ANY ((ARRAY['clinical_record'::character varying, 'vaccinations'::character varying, 'medications'::character varying, 'lab_results'::character varying, 'billing'::character varying, 'marketing'::character varying])::text[]))),
    CONSTRAINT consents_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'revoked'::character varying, 'expired'::character varying])::text[])))
);

ALTER TABLE ONLY public.consents FORCE ROW LEVEL SECURITY;


--
-- Name: consents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.consents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: consents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.consents_id_seq OWNED BY public.consents.id;


--
-- Name: countries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.countries (
    code character(2) NOT NULL,
    name_bs character varying(255),
    name_sr character varying(255),
    name_sr_cyrl character varying(255),
    name_hr character varying(255),
    name_sl character varying(255),
    name_mk character varying(255),
    name_en character varying(255),
    currency_code character varying(3),
    phone_prefix character varying(255),
    emergency_number character varying(255),
    timezones json,
    regions json,
    is_eu boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL
);


--
-- Name: data_sharing_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.data_sharing_requests (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    target_organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint,
    requested_purposes json NOT NULL,
    requested_scope json,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    reason text,
    requested_at timestamp(0) without time zone NOT NULL,
    responded_at timestamp(0) without time zone,
    responded_by bigint,
    rejection_reason text,
    expires_at timestamp(0) without time zone,
    access_granted_at timestamp(0) without time zone,
    access_revoked_at timestamp(0) without time zone,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT data_sharing_requests_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'approved'::character varying, 'rejected'::character varying, 'expired'::character varying, 'revoked'::character varying])::text[])))
);

ALTER TABLE ONLY public.data_sharing_requests FORCE ROW LEVEL SECURITY;


--
-- Name: data_sharing_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.data_sharing_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: data_sharing_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.data_sharing_requests_id_seq OWNED BY public.data_sharing_requests.id;


--
-- Name: deworming; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.deworming (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    encounter_id bigint,
    product_id bigint,
    batch_id bigint,
    administered_by bigint NOT NULL,
    product_name character varying(255) NOT NULL,
    active_ingredient character varying(255),
    dose_given numeric(8,3),
    dose_unit character varying(255),
    route character varying(255) NOT NULL,
    administered_at timestamp(0) without time zone NOT NULL,
    next_due_at date,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT deworming_route_check CHECK (((route)::text = ANY ((ARRAY['PO'::character varying, 'TOP'::character varying, 'SC'::character varying, 'IM'::character varying])::text[])))
);

ALTER TABLE ONLY public.deworming FORCE ROW LEVEL SECURITY;


--
-- Name: deworming_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.deworming_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: deworming_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.deworming_id_seq OWNED BY public.deworming.id;


--
-- Name: directory_claim_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_claim_requests (
    id bigint NOT NULL,
    directory_profile_id bigint NOT NULL,
    status character varying(12) DEFAULT 'pending'::character varying NOT NULL,
    method character varying(10) DEFAULT 'manual'::character varying NOT NULL,
    contact_name character varying(120) NOT NULL,
    contact_email character varying(200) NOT NULL,
    contact_phone character varying(60),
    message text,
    code_hash character varying(100),
    code_expires_at timestamp(0) without time zone,
    code_attempts smallint DEFAULT '0'::smallint NOT NULL,
    verified_at timestamp(0) without time zone,
    reviewed_by bigint,
    reviewed_at timestamp(0) without time zone,
    decision_note character varying(300),
    created_organization_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT directory_claim_requests_method_check CHECK (((method)::text = ANY ((ARRAY['code'::character varying, 'manual'::character varying])::text[]))),
    CONSTRAINT directory_claim_requests_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'code_sent'::character varying, 'verified'::character varying, 'approved'::character varying, 'rejected'::character varying])::text[])))
);

ALTER TABLE ONLY public.directory_claim_requests FORCE ROW LEVEL SECURITY;


--
-- Name: directory_claim_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.directory_claim_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: directory_claim_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.directory_claim_requests_id_seq OWNED BY public.directory_claim_requests.id;


--
-- Name: directory_correction_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_correction_requests (
    id bigint NOT NULL,
    directory_profile_id bigint NOT NULL,
    kind character varying(12) NOT NULL,
    message text NOT NULL,
    contact_email character varying(200),
    status character varying(12) DEFAULT 'open'::character varying NOT NULL,
    handled_by bigint,
    handled_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT directory_correction_requests_kind_check CHECK (((kind)::text = ANY ((ARRAY['correction'::character varying, 'removal'::character varying])::text[]))),
    CONSTRAINT directory_correction_requests_status_check CHECK (((status)::text = ANY ((ARRAY['open'::character varying, 'applied'::character varying, 'dismissed'::character varying])::text[])))
);

ALTER TABLE ONLY public.directory_correction_requests FORCE ROW LEVEL SECURITY;


--
-- Name: directory_correction_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.directory_correction_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: directory_correction_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.directory_correction_requests_id_seq OWNED BY public.directory_correction_requests.id;


--
-- Name: directory_listing_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_listing_locales (
    id bigint NOT NULL,
    directory_listing_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text,
    services_offered jsonb,
    specialties jsonb
);

ALTER TABLE ONLY public.directory_listing_locales FORCE ROW LEVEL SECURITY;


--
-- Name: directory_listing_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.directory_listing_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: directory_listing_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.directory_listing_locales_id_seq OWNED BY public.directory_listing_locales.id;


--
-- Name: directory_listings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_listings (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    slug character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    display_name jsonb,
    description jsonb,
    services_offered jsonb,
    species_treated jsonb,
    specialties jsonb,
    languages_spoken jsonb,
    facilities jsonb,
    emergency_info jsonb,
    payment_methods jsonb,
    insurance_accepted jsonb,
    website character varying(255),
    social_links jsonb,
    photos jsonb,
    videos jsonb,
    rating_average numeric(3,2) DEFAULT '0'::numeric NOT NULL,
    rating_count integer DEFAULT 0 NOT NULL,
    view_count integer DEFAULT 0 NOT NULL,
    inquiry_count integer DEFAULT 0 NOT NULL,
    published_at timestamp(0) without time zone,
    featured_until timestamp(0) without time zone,
    seo jsonb,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT directory_listings_status_check CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'published'::character varying, 'suspended'::character varying, 'archived'::character varying])::text[])))
);

ALTER TABLE ONLY public.directory_listings FORCE ROW LEVEL SECURITY;


--
-- Name: directory_listings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.directory_listings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: directory_listings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.directory_listings_id_seq OWNED BY public.directory_listings.id;


--
-- Name: directory_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.directory_profiles (
    id bigint NOT NULL,
    slug character varying(160) NOT NULL,
    name character varying(200) NOT NULL,
    kind character varying(20) NOT NULL,
    country_code character varying(2) DEFAULT 'BA'::character varying NOT NULL,
    entity character varying(10),
    canton character varying(80),
    city character varying(120) NOT NULL,
    city_slug character varying(120) NOT NULL,
    address character varying(200),
    phone character varying(60),
    email character varying(200),
    website character varying(200),
    working_hours character varying(300),
    serves_pets boolean DEFAULT false NOT NULL,
    serves_livestock boolean DEFAULT false NOT NULL,
    has_emergency boolean DEFAULT false NOT NULL,
    open_weekends boolean DEFAULT false NOT NULL,
    field_visits boolean DEFAULT false NOT NULL,
    status character varying(12) DEFAULT 'active'::character varying NOT NULL,
    claimed_organization_id bigint,
    claimed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    city_id bigint,
    CONSTRAINT directory_profiles_kind_check CHECK (((kind)::text = ANY ((ARRAY['ambulance'::character varying, 'station'::character varying, 'pharmacy'::character varying, 'clinic'::character varying])::text[]))),
    CONSTRAINT directory_profiles_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'claimed'::character varying, 'hidden'::character varying, 'removed'::character varying])::text[])))
);

ALTER TABLE ONLY public.directory_profiles FORCE ROW LEVEL SECURITY;


--
-- Name: directory_profiles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.directory_profiles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: directory_profiles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.directory_profiles_id_seq OWNED BY public.directory_profiles.id;


--
-- Name: document_shares; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.document_shares (
    id bigint NOT NULL,
    document_id bigint NOT NULL,
    token character varying(255) NOT NULL,
    created_by bigint NOT NULL,
    allowed_emails json,
    expires_at timestamp(0) without time zone NOT NULL,
    max_access_count integer,
    access_count integer DEFAULT 0 NOT NULL,
    last_accessed_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.document_shares FORCE ROW LEVEL SECURITY;


--
-- Name: document_shares_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.document_shares_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: document_shares_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.document_shares_id_seq OWNED BY public.document_shares.id;


--
-- Name: documents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.documents (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    type character varying(255) NOT NULL,
    owner_id bigint,
    animal_id bigint,
    encounter_id bigint,
    appointment_id bigint,
    clinical_record_id bigint,
    invoice_id bigint,
    vaccination_id bigint,
    filename character varying(255) NOT NULL,
    original_filename character varying(255) NOT NULL,
    mime_type character varying(255) NOT NULL,
    file_size bigint NOT NULL,
    storage_disk character varying(255) NOT NULL,
    storage_path character varying(255) NOT NULL,
    checksum character varying(255) NOT NULL,
    metadata json,
    visibility character varying(255) DEFAULT 'private'::character varying NOT NULL,
    status character varying(255) DEFAULT 'uploading'::character varying NOT NULL,
    uploaded_by bigint,
    processed_at timestamp(0) without time zone,
    processing_error text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT documents_status_check CHECK (((status)::text = ANY ((ARRAY['uploading'::character varying, 'processing'::character varying, 'ready'::character varying, 'failed'::character varying, 'archived'::character varying])::text[]))),
    CONSTRAINT documents_visibility_check CHECK (((visibility)::text = ANY ((ARRAY['private'::character varying, 'owner'::character varying, 'organization'::character varying, 'public'::character varying])::text[])))
);

ALTER TABLE ONLY public.documents FORCE ROW LEVEL SECURITY;


--
-- Name: documents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.documents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: documents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.documents_id_seq OWNED BY public.documents.id;


--
-- Name: emergency_cases; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.emergency_cases (
    id bigint NOT NULL,
    organization_id bigint,
    animal_id bigint,
    owner_id bigint,
    caller_name character varying(255),
    caller_phone character varying(255),
    description text NOT NULL,
    triage_result json,
    triage_urgency character varying(255),
    recommended_specialty character varying(255),
    routed_to_organization_id bigint,
    routed_to_practitioner_id bigint,
    accepted_by bigint,
    received_at timestamp(0) without time zone NOT NULL,
    triaged_at timestamp(0) without time zone,
    routed_at timestamp(0) without time zone,
    accepted_at timestamp(0) without time zone,
    arrived_at timestamp(0) without time zone,
    status character varying(255) DEFAULT 'received'::character varying NOT NULL,
    outcome text,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    public_token_hash character(64),
    CONSTRAINT emergency_cases_status_check CHECK (((status)::text = ANY ((ARRAY['received'::character varying, 'triaged'::character varying, 'routed'::character varying, 'accepted'::character varying, 'arrived'::character varying, 'in_treatment'::character varying, 'completed'::character varying, 'referred'::character varying, 'cancelled'::character varying])::text[]))),
    CONSTRAINT emergency_cases_triage_urgency_check CHECK (((triage_urgency)::text = ANY ((ARRAY['emergency'::character varying, 'urgent'::character varying, 'soon'::character varying, 'routine'::character varying])::text[])))
);

ALTER TABLE ONLY public.emergency_cases FORCE ROW LEVEL SECURITY;


--
-- Name: emergency_cases_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.emergency_cases_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: emergency_cases_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.emergency_cases_id_seq OWNED BY public.emergency_cases.id;


--
-- Name: emergency_duty_shifts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.emergency_duty_shifts (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    practitioner_id bigint NOT NULL,
    duty_type character varying(255) NOT NULL,
    date date NOT NULL,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    is_primary boolean DEFAULT true NOT NULL,
    backup_practitioner_ids json,
    notes character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT emergency_duty_shifts_duty_type_check CHECK (((duty_type)::text = ANY ((ARRAY['day'::character varying, 'night'::character varying, 'weekend'::character varying, 'holiday'::character varying, '24h'::character varying])::text[])))
);

ALTER TABLE ONLY public.emergency_duty_shifts FORCE ROW LEVEL SECURITY;


--
-- Name: emergency_duty_shifts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.emergency_duty_shifts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: emergency_duty_shifts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.emergency_duty_shifts_id_seq OWNED BY public.emergency_duty_shifts.id;


--
-- Name: emergency_routing_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.emergency_routing_log (
    id bigint NOT NULL,
    emergency_case_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    distance_km numeric(8,2),
    estimated_duration_min integer,
    has_species_capability boolean DEFAULT false NOT NULL,
    has_emergency_capability boolean DEFAULT false NOT NULL,
    has_duty_shift boolean DEFAULT false NOT NULL,
    result character varying(255),
    contacted_at timestamp(0) without time zone NOT NULL,
    responded_at timestamp(0) without time zone,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT emergency_routing_log_result_check CHECK (((result)::text = ANY ((ARRAY['contacted'::character varying, 'accepted'::character varying, 'declined'::character varying, 'timeout'::character varying, 'unreachable'::character varying])::text[])))
);

ALTER TABLE ONLY public.emergency_routing_log FORCE ROW LEVEL SECURITY;


--
-- Name: emergency_routing_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.emergency_routing_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: emergency_routing_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.emergency_routing_log_id_seq OWNED BY public.emergency_routing_log.id;


--
-- Name: encounters; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.encounters (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    practitioner_id bigint,
    room_id bigint,
    appointment_id bigint,
    type character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'planned'::character varying NOT NULL,
    started_at timestamp(0) without time zone,
    ended_at timestamp(0) without time zone,
    chief_complaint text,
    history text,
    vital_signs json,
    triage json,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT encounters_status_check CHECK (((status)::text = ANY ((ARRAY['planned'::character varying, 'in_progress'::character varying, 'completed'::character varying, 'cancelled'::character varying])::text[]))),
    CONSTRAINT encounters_type_check CHECK (((type)::text = ANY ((ARRAY['consultation'::character varying, 'vaccination'::character varying, 'surgery'::character varying, 'emergency'::character varying, 'hospitalization'::character varying, 'recheck'::character varying, 'telemedicine'::character varying, 'euthanasia'::character varying])::text[])))
);

ALTER TABLE ONLY public.encounters FORCE ROW LEVEL SECURITY;


--
-- Name: encounters_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.encounters_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: encounters_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.encounters_id_seq OWNED BY public.encounters.id;


--
-- Name: farm_herds; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.farm_herds (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    farm_id bigint NOT NULL,
    species_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    head_count integer DEFAULT 0 NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.farm_herds FORCE ROW LEVEL SECURITY;


--
-- Name: farm_herds_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.farm_herds_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: farm_herds_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.farm_herds_id_seq OWNED BY public.farm_herds.id;


--
-- Name: farms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.farms (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint,
    name character varying(255) NOT NULL,
    address character varying(255),
    city character varying(255),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    city_id bigint
);

ALTER TABLE ONLY public.farms FORCE ROW LEVEL SECURITY;


--
-- Name: farms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.farms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: farms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.farms_id_seq OWNED BY public.farms.id;


--
-- Name: fiscal_item_codes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscal_item_codes (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    price_item_id bigint,
    code_number bigint NOT NULL,
    fiscal_name text,
    tax_label text,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT fiscal_item_codes_code_number_check CHECK (((code_number >= 1) AND (code_number <= '99999999999999'::bigint)))
);

ALTER TABLE ONLY public.fiscal_item_codes FORCE ROW LEVEL SECURITY;


--
-- Name: fiscal_item_codes_code_number_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.fiscal_item_codes ALTER COLUMN code_number ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.fiscal_item_codes_code_number_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: fiscal_item_codes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscal_item_codes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscal_item_codes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscal_item_codes_id_seq OWNED BY public.fiscal_item_codes.id;


--
-- Name: fiscal_outbox; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscal_outbox (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    invoice_id bigint NOT NULL,
    kind text NOT NULL,
    idempotency_key text NOT NULL,
    request_id text NOT NULL,
    status text DEFAULT 'pending'::text NOT NULL,
    payload jsonb NOT NULL,
    attempts integer DEFAULT 0 NOT NULL,
    post_attempts integer DEFAULT 0 NOT NULL,
    next_attempt_at timestamp with time zone,
    locked_until timestamp with time zone,
    posted_at timestamp with time zone,
    last_attempt_at timestamp with time zone,
    last_error_class text,
    sent_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT fiscal_outbox_kind_check CHECK ((kind = ANY (ARRAY['sale'::text, 'refund'::text, 'copy'::text, 'training'::text]))),
    CONSTRAINT fiscal_outbox_request_id_check CHECK ((request_id ~ '^[A-Za-z0-9]{1,32}$'::text)),
    CONSTRAINT fiscal_outbox_status_check CHECK ((status = ANY (ARRAY['pending'::text, 'sent'::text, 'failed'::text, 'needs_reconcile'::text])))
);

ALTER TABLE ONLY public.fiscal_outbox FORCE ROW LEVEL SECURITY;


--
-- Name: fiscal_outbox_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscal_outbox_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscal_outbox_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscal_outbox_id_seq OWNED BY public.fiscal_outbox.id;


--
-- Name: fiscal_receipts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscal_receipts (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    invoice_id bigint NOT NULL,
    outbox_id bigint NOT NULL,
    jurisdiction text NOT NULL,
    kind text NOT NULL,
    request_id text NOT NULL,
    fiscal_number text NOT NULL,
    counter text,
    total_amount numeric(12,2),
    issued_at timestamp with time zone,
    verification_url text,
    qr_code text,
    signature text,
    signed_by text,
    device_serial text,
    tin text,
    tax_group_revision integer,
    tax_items jsonb DEFAULT '[]'::jsonb NOT NULL,
    messages text,
    image_format text,
    image text,
    print_error boolean DEFAULT false NOT NULL,
    referent_number text,
    referent_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT fiscal_receipts_kind_check CHECK ((kind = ANY (ARRAY['sale'::text, 'refund'::text, 'copy'::text, 'training'::text])))
);

ALTER TABLE ONLY public.fiscal_receipts FORCE ROW LEVEL SECURITY;


--
-- Name: fiscal_receipts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscal_receipts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscal_receipts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscal_receipts_id_seq OWNED BY public.fiscal_receipts.id;


--
-- Name: fiscal_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscal_settings (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    jurisdiction text DEFAULT 'ba-srp'::text NOT NULL,
    mode text DEFAULT 'off'::text NOT NULL,
    transport text DEFAULT 'local'::text NOT NULL,
    base_url text,
    api_key_enc text,
    device_serial text,
    cashier text,
    default_tax_label text,
    receipt_layout text DEFAULT 'Slip'::text NOT NULL,
    image_format text DEFAULT 'Png'::text NOT NULL,
    training_mode boolean DEFAULT false NOT NULL,
    device_state jsonb,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT fiscal_settings_image_format_check CHECK ((image_format = ANY (ARRAY['Png'::text, 'Pdf'::text, 'Html'::text]))),
    CONSTRAINT fiscal_settings_jurisdiction_check CHECK ((jurisdiction = 'ba-srp'::text)),
    CONSTRAINT fiscal_settings_mode_check CHECK ((mode = ANY (ARRAY['off'::text, 'optional'::text, 'required'::text]))),
    CONSTRAINT fiscal_settings_receipt_layout_check CHECK ((receipt_layout = ANY (ARRAY['Slip'::text, 'Invoice'::text]))),
    CONSTRAINT fiscal_settings_transport_check CHECK ((transport = ANY (ARRAY['local'::text, 'cloud'::text])))
);

ALTER TABLE ONLY public.fiscal_settings FORCE ROW LEVEL SECURITY;


--
-- Name: fiscal_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscal_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscal_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscal_settings_id_seq OWNED BY public.fiscal_settings.id;


--
-- Name: fiscalization_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fiscalization_log (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    invoice_id bigint,
    jurisdiction character varying(10) NOT NULL,
    request_type character varying(255) NOT NULL,
    request_payload json,
    response_payload json,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    error_code character varying(255),
    error_message text,
    fiscal_number character varying(255),
    qr_code character varying(255),
    requested_at timestamp(0) without time zone NOT NULL,
    responded_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT fiscalization_log_status_check CHECK (((status)::text = ANY ((ARRAY['success'::character varying, 'failed'::character varying, 'pending'::character varying])::text[])))
);

ALTER TABLE ONLY public.fiscalization_log FORCE ROW LEVEL SECURITY;


--
-- Name: fiscalization_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fiscalization_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fiscalization_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fiscalization_log_id_seq OWNED BY public.fiscalization_log.id;


--
-- Name: geo_cities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.geo_cities (
    id bigint NOT NULL,
    geonames_id bigint NOT NULL,
    country_code character(2) NOT NULL,
    region_id bigint,
    area_code character varying(20),
    name character varying(255) NOT NULL,
    name_cyr character varying(255),
    name_en character varying(255),
    kind character varying(20) NOT NULL,
    postal_code character varying(12),
    lat double precision,
    lon double precision,
    population integer,
    aliases text,
    search text NOT NULL,
    is_active boolean DEFAULT true NOT NULL
);


--
-- Name: geo_cities_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.geo_cities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: geo_cities_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.geo_cities_id_seq OWNED BY public.geo_cities.id;


--
-- Name: geo_countries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.geo_countries (
    code character(2) NOT NULL,
    iso3 character(3),
    name_sr character varying(255),
    name_sr_cyrl character varying(255),
    name_bs character varying(255),
    name_hr character varying(255),
    name_en character varying(255),
    phone_code character varying(8),
    currency_code character(3),
    currency_name character varying(40),
    geonames_id bigint,
    separate_mode_only boolean DEFAULT false NOT NULL
);


--
-- Name: geo_regions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.geo_regions (
    id bigint NOT NULL,
    code character varying(40) NOT NULL,
    country_code character(2) NOT NULL,
    parent_id bigint,
    type character varying(20) NOT NULL,
    name character varying(255) NOT NULL,
    name_cyr character varying(255),
    name_en character varying(255),
    area_code character varying(20),
    geonames_id bigint,
    wikidata_id character varying(20),
    lat double precision,
    lon double precision,
    population integer
);


--
-- Name: geo_regions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.geo_regions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: geo_regions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.geo_regions_id_seq OWNED BY public.geo_regions.id;


--
-- Name: herd_animals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.herd_animals (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    farm_id bigint NOT NULL,
    farm_herd_id bigint,
    species_id bigint NOT NULL,
    ear_tag character varying(255) NOT NULL,
    secondary_id character varying(255),
    sex character varying(255) DEFAULT 'unknown'::character varying NOT NULL,
    birth_date date,
    location character varying(255),
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT herd_animals_sex_check CHECK (((sex)::text = ANY ((ARRAY['male'::character varying, 'female'::character varying, 'unknown'::character varying])::text[]))),
    CONSTRAINT herd_animals_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'sold'::character varying, 'deceased'::character varying])::text[])))
);

ALTER TABLE ONLY public.herd_animals FORCE ROW LEVEL SECURITY;


--
-- Name: herd_animals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.herd_animals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: herd_animals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.herd_animals_id_seq OWNED BY public.herd_animals.id;


--
-- Name: herd_health_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.herd_health_events (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    farm_id bigint NOT NULL,
    farm_herd_id bigint,
    herd_animal_id bigint,
    event_type character varying(255) NOT NULL,
    title character varying(255) NOT NULL,
    product_name character varying(255),
    performed_at timestamp(0) without time zone NOT NULL,
    next_due_at date,
    performed_by bigint,
    performed_by_name character varying(255),
    withdrawal_confirmation_id bigint,
    notes text,
    owner_visible boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT herd_health_events_event_type_check CHECK (((event_type)::text = ANY ((ARRAY['vaccination'::character varying, 'treatment'::character varying, 'deworming'::character varying, 'inspection'::character varying])::text[])))
);

ALTER TABLE ONLY public.herd_health_events FORCE ROW LEVEL SECURITY;


--
-- Name: herd_health_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.herd_health_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: herd_health_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.herd_health_events_id_seq OWNED BY public.herd_health_events.id;


--
-- Name: hospitalization_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.hospitalization_records (
    id bigint NOT NULL,
    clinical_record_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    attending_vet_id bigint NOT NULL,
    cage_id bigint,
    admission_reason text,
    treatment_plan json,
    monitoring_schedule json,
    daily_notes json,
    fluid_therapy json,
    nutrition json,
    admitted_at timestamp(0) without time zone NOT NULL,
    discharged_at timestamp(0) without time zone,
    discharge_status character varying(255),
    discharge_instructions text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT hospitalization_records_discharge_status_check CHECK (((discharge_status)::text = ANY ((ARRAY['recovered'::character varying, 'improved'::character varying, 'stable'::character varying, 'transferred'::character varying, 'deceased'::character varying, 'euthanized'::character varying, 'ama'::character varying])::text[])))
);

ALTER TABLE ONLY public.hospitalization_records FORCE ROW LEVEL SECURITY;


--
-- Name: hospitalization_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.hospitalization_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: hospitalization_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.hospitalization_records_id_seq OWNED BY public.hospitalization_records.id;


--
-- Name: inventory_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_batches (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    inventory_item_id bigint NOT NULL,
    batch_number character varying(255) NOT NULL,
    manufacture_date date,
    expiry_date date,
    quantity_received numeric(10,3) NOT NULL,
    quantity_remaining numeric(10,3) NOT NULL,
    unit_cost numeric(12,4),
    supplier_name character varying(255),
    supplier_batch_ref character varying(255),
    invoice_ref character varying(255),
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    storage_conditions json,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    warehouse_id bigint,
    CONSTRAINT inventory_batches_quantity_remaining_non_negative CHECK ((quantity_remaining >= (0)::numeric)),
    CONSTRAINT inventory_batches_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'expired'::character varying, 'recalled'::character varying, 'depleted'::character varying, 'quarantine'::character varying])::text[])))
);

ALTER TABLE ONLY public.inventory_batches FORCE ROW LEVEL SECURITY;


--
-- Name: inventory_batches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_batches_id_seq OWNED BY public.inventory_batches.id;


--
-- Name: inventory_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_items (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    code character varying(50),
    name character varying(255) NOT NULL,
    name_localized json,
    type character varying(255) NOT NULL,
    manufacturer character varying(255),
    atc_vet_code character varying(255),
    active_ingredient character varying(255),
    concentration character varying(255),
    form character varying(255),
    pack_size character varying(255),
    target_species json,
    indications json,
    contraindications json,
    withdrawal_times json,
    requires_cold_chain boolean DEFAULT false NOT NULL,
    is_controlled boolean DEFAULT false NOT NULL,
    controlled_schedule character varying(255),
    requires_batch_tracking boolean DEFAULT false NOT NULL,
    requires_expiry_tracking boolean DEFAULT false NOT NULL,
    min_stock_level numeric(10,3) DEFAULT '0'::numeric NOT NULL,
    reorder_level numeric(10,3) DEFAULT '0'::numeric NOT NULL,
    reorder_quantity numeric(10,3) DEFAULT '0'::numeric NOT NULL,
    default_unit character varying(255) DEFAULT 'pcs'::character varying NOT NULL,
    purchase_price numeric(12,4),
    sale_price numeric(12,2),
    vat_rate numeric(5,2) DEFAULT '17'::numeric NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    supplier_ids json,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT inventory_items_type_check CHECK (((type)::text = ANY ((ARRAY['medication'::character varying, 'vaccine'::character varying, 'consumable'::character varying, 'controlled_substance'::character varying, 'diet'::character varying, 'other'::character varying])::text[])))
);

ALTER TABLE ONLY public.inventory_items FORCE ROW LEVEL SECURITY;


--
-- Name: inventory_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_items_id_seq OWNED BY public.inventory_items.id;


--
-- Name: inventory_movements; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_movements (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    inventory_item_id bigint NOT NULL,
    batch_id bigint,
    type character varying(255) NOT NULL,
    quantity numeric(10,3) NOT NULL,
    unit character varying(255),
    unit_cost numeric(12,4),
    source_location_id bigint,
    destination_location_id bigint,
    related_animal_id bigint,
    related_encounter_id bigint,
    related_medication_id bigint,
    related_invoice_id bigint,
    performed_by bigint NOT NULL,
    verified_by bigint,
    reason text,
    metadata json,
    occurred_at timestamp(0) without time zone NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    idempotency_key character varying(100),
    source_warehouse_id bigint,
    destination_warehouse_id bigint,
    transfer_ref uuid,
    CONSTRAINT inventory_movements_type_check CHECK (((type)::text = ANY ((ARRAY['receipt'::character varying, 'dispense'::character varying, 'administration'::character varying, 'waste'::character varying, 'adjustment'::character varying, 'transfer'::character varying, 'return'::character varying])::text[])))
);

ALTER TABLE ONLY public.inventory_movements FORCE ROW LEVEL SECURITY;


--
-- Name: inventory_movements_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_movements_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_movements_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_movements_id_seq OWNED BY public.inventory_movements.id;


--
-- Name: inventory_suppliers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inventory_suppliers (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    contact_person character varying(255),
    email character varying(255),
    phone character varying(255),
    address character varying(255),
    city character varying(255),
    country_code character(2),
    vat_number character varying(255),
    payment_terms_days integer DEFAULT 30 NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    bank_details json,
    is_preferred boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.inventory_suppliers FORCE ROW LEVEL SECURITY;


--
-- Name: inventory_suppliers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inventory_suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inventory_suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inventory_suppliers_id_seq OWNED BY public.inventory_suppliers.id;


--
-- Name: invoices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invoices (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint,
    appointment_id bigint,
    invoice_number character varying(255) NOT NULL,
    fiscal_number character varying(255),
    type character varying(255) DEFAULT 'standard'::character varying NOT NULL,
    status character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    issue_date date NOT NULL,
    due_date date NOT NULL,
    paid_at date,
    subtotal numeric(12,2) DEFAULT '0'::numeric NOT NULL,
    vat_amount numeric(12,2) DEFAULT '0'::numeric NOT NULL,
    total numeric(12,2) DEFAULT '0'::numeric NOT NULL,
    paid_amount numeric(12,2) DEFAULT '0'::numeric NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    fiscalization_jurisdiction character varying(10),
    fiscalization_response json,
    fiscalization_qr character varying(255),
    fiscalization_errors json,
    line_items json NOT NULL,
    notes json,
    created_by bigint,
    issued_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT invoices_status_check CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'issued'::character varying, 'paid'::character varying, 'partially_paid'::character varying, 'overdue'::character varying, 'cancelled'::character varying, 'refunded'::character varying])::text[]))),
    CONSTRAINT invoices_type_check CHECK (((type)::text = ANY ((ARRAY['standard'::character varying, 'proforma'::character varying, 'credit_note'::character varying, 'debit_note'::character varying])::text[])))
);

ALTER TABLE ONLY public.invoices FORCE ROW LEVEL SECURITY;


--
-- Name: invoices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invoices_id_seq OWNED BY public.invoices.id;


--
-- Name: lab_results; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lab_results (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    encounter_id bigint,
    animal_id bigint NOT NULL,
    requested_by bigint,
    test_name character varying(255) NOT NULL,
    test_code character varying(255),
    category character varying(255),
    results json NOT NULL,
    lab_name character varying(255),
    lab_accession_number character varying(255),
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    collected_at timestamp(0) without time zone,
    reported_at timestamp(0) without time zone,
    interpretation text,
    attachments json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT lab_results_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'in_progress'::character varying, 'completed'::character varying, 'cancelled'::character varying, 'amended'::character varying])::text[])))
);

ALTER TABLE ONLY public.lab_results FORCE ROW LEVEL SECURITY;


--
-- Name: lab_results_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lab_results_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lab_results_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lab_results_id_seq OWNED BY public.lab_results.id;


--
-- Name: lab_samples; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lab_samples (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint,
    farm_id bigint,
    farm_herd_id bigint,
    herd_animal_id bigint,
    sample_code character varying(255) NOT NULL,
    sample_type character varying(255) NOT NULL,
    collected_at timestamp(0) without time zone NOT NULL,
    collected_by bigint,
    collected_by_name character varying(255),
    tests_requested json,
    status character varying(255) DEFAULT 'received'::character varying NOT NULL,
    external_lab_name character varying(255),
    sent_to_lab_at timestamp(0) without time zone,
    reported_at timestamp(0) without time zone,
    results json,
    result_document_id bigint,
    veterinarian_note text,
    released_to_owner boolean DEFAULT false NOT NULL,
    released_at timestamp(0) without time zone,
    owner_notified_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT lab_samples_status_check CHECK (((status)::text = ANY ((ARRAY['received'::character varying, 'in_progress'::character varying, 'sent_to_lab'::character varying, 'completed'::character varying, 'cancelled'::character varying])::text[])))
);

ALTER TABLE ONLY public.lab_samples FORCE ROW LEVEL SECURITY;


--
-- Name: lab_samples_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lab_samples_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lab_samples_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lab_samples_id_seq OWNED BY public.lab_samples.id;


--
-- Name: lost_pet_reports; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lost_pet_reports (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    public_id uuid NOT NULL,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    last_seen_area character varying(160),
    last_seen_at timestamp(0) without time zone,
    description text,
    show_animal_name boolean DEFAULT false NOT NULL,
    resolved_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    photo_path character varying(255),
    photo_updated_at timestamp(0) without time zone,
    CONSTRAINT lost_pet_reports_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'found'::character varying, 'closed'::character varying])::text[])))
);

ALTER TABLE ONLY public.lost_pet_reports FORCE ROW LEVEL SECURITY;


--
-- Name: lost_pet_reports_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lost_pet_reports_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lost_pet_reports_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lost_pet_reports_id_seq OWNED BY public.lost_pet_reports.id;


--
-- Name: mail_rotation_stats; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.mail_rotation_stats (
    id bigint NOT NULL,
    provider character varying(40) NOT NULL,
    bucket_hour timestamp(0) with time zone NOT NULL,
    priority character varying(16) NOT NULL,
    outcome character varying(40) NOT NULL,
    count integer DEFAULT 0 NOT NULL,
    duration_ms_total bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: mail_rotation_stats_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.mail_rotation_stats_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: mail_rotation_stats_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.mail_rotation_stats_id_seq OWNED BY public.mail_rotation_stats.id;


--
-- Name: marketing_consents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.marketing_consents (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    purpose character varying(32) NOT NULL,
    source character varying(32) NOT NULL,
    notice_version character varying(32) NOT NULL,
    recorded_by_user_id bigint,
    granted_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    revoked_at timestamp(0) without time zone,
    revoke_source character varying(32),
    revoked_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT marketing_consents_purpose_check CHECK (((purpose)::text = ANY ((ARRAY['birthday_greeting'::character varying, 'recall'::character varying])::text[]))),
    CONSTRAINT marketing_consents_source_check CHECK (((source)::text = ANY ((ARRAY['owner_portal'::character varying, 'in_practice'::character varying, 'unsubscribe_link'::character varying])::text[])))
);

ALTER TABLE ONLY public.marketing_consents FORCE ROW LEVEL SECURITY;


--
-- Name: marketing_consents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.marketing_consents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: marketing_consents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.marketing_consents_id_seq OWNED BY public.marketing_consents.id;


--
-- Name: marketplace_item_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.marketplace_item_locales (
    id bigint NOT NULL,
    marketplace_item_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text,
    category character varying(255)
);

ALTER TABLE ONLY public.marketplace_item_locales FORCE ROW LEVEL SECURITY;


--
-- Name: marketplace_item_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.marketplace_item_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: marketplace_item_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.marketplace_item_locales_id_seq OWNED BY public.marketplace_item_locales.id;


--
-- Name: marketplace_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.marketplace_items (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    directory_listing_id bigint,
    type character varying(255) NOT NULL,
    code character varying(50),
    name jsonb,
    description jsonb,
    category jsonb,
    tags jsonb,
    price numeric(12,2) NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    vat_rate numeric(5,2) DEFAULT '17'::numeric NOT NULL,
    images jsonb,
    attributes jsonb,
    requires_prescription boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    is_featured boolean DEFAULT false NOT NULL,
    stock_quantity integer,
    min_order_quantity integer DEFAULT 1 NOT NULL,
    max_order_quantity integer,
    shipping_info jsonb,
    published_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.marketplace_items FORCE ROW LEVEL SECURITY;


--
-- Name: marketplace_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.marketplace_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: marketplace_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.marketplace_items_id_seq OWNED BY public.marketplace_items.id;


--
-- Name: medications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.medications (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    encounter_id bigint,
    clinical_record_id bigint,
    prescriber_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    active_ingredient character varying(255),
    concentration character varying(255),
    route character varying(255) NOT NULL,
    dose_amount numeric(10,3),
    dose_unit character varying(255),
    frequency character varying(255) NOT NULL,
    duration character varying(255),
    instructions text,
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    started_at date NOT NULL,
    ended_at date,
    is_cri boolean DEFAULT false NOT NULL,
    cri_details json,
    batch_number character varying(255),
    expiry_date date,
    is_controlled boolean DEFAULT false NOT NULL,
    controlled_schedule character varying(255),
    administrations json,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT medications_route_check CHECK (((route)::text = ANY ((ARRAY['PO'::character varying, 'SC'::character varying, 'IM'::character varying, 'IV'::character varying, 'TOP'::character varying])::text[]))),
    CONSTRAINT medications_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'completed'::character varying, 'stopped'::character varying])::text[])))
);

ALTER TABLE ONLY public.medications FORCE ROW LEVEL SECURITY;


--
-- Name: medications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.medications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: medications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.medications_id_seq OWNED BY public.medications.id;


--
-- Name: memberships; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.memberships (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    plan character varying(255) NOT NULL,
    billing_cycle character varying(255) NOT NULL,
    price numeric(10,2) NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    status character varying(255) DEFAULT 'trial'::character varying NOT NULL,
    trial_ends_at timestamp(0) without time zone,
    current_period_ends_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    payment_provider character varying(255),
    payment_provider_subscription_id character varying(255),
    features json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT memberships_status_check CHECK (((status)::text = ANY ((ARRAY['trial'::character varying, 'active'::character varying, 'past_due'::character varying, 'cancelled'::character varying, 'expired'::character varying])::text[])))
);

ALTER TABLE ONLY public.memberships FORCE ROW LEVEL SECURITY;


--
-- Name: memberships_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.memberships_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: memberships_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.memberships_id_seq OWNED BY public.memberships.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: notification_templates; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.notification_templates (
    id bigint NOT NULL,
    organization_id bigint,
    key character varying(255) NOT NULL,
    channel character varying(255) NOT NULL,
    subject json,
    body json,
    variables json,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.notification_templates FORCE ROW LEVEL SECURITY;


--
-- Name: notification_templates_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.notification_templates_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: notification_templates_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.notification_templates_id_seq OWNED BY public.notification_templates.id;


--
-- Name: notifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.notifications (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    type character varying(255) NOT NULL,
    notifiable_id bigint,
    notifiable_type character varying(255),
    data json NOT NULL,
    channel character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    priority integer DEFAULT 5 NOT NULL,
    scheduled_at timestamp(0) without time zone,
    sent_at timestamp(0) without time zone,
    delivered_at timestamp(0) without time zone,
    read_at timestamp(0) without time zone,
    error_message text,
    retry_count integer DEFAULT 0 NOT NULL,
    template_id bigint,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT notifications_channel_check CHECK (((channel)::text = ANY ((ARRAY['database'::character varying, 'mail'::character varying, 'sms'::character varying, 'whatsapp'::character varying, 'push'::character varying, 'telegram'::character varying, 'viber'::character varying])::text[]))),
    CONSTRAINT notifications_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'sent'::character varying, 'delivered'::character varying, 'failed'::character varying, 'read'::character varying])::text[])))
);

ALTER TABLE ONLY public.notifications FORCE ROW LEVEL SECURITY;


--
-- Name: notifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.notifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: notifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.notifications_id_seq OWNED BY public.notifications.id;


--
-- Name: organization_channel_settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.organization_channel_settings (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    channel character varying(20) NOT NULL,
    enabled boolean DEFAULT true NOT NULL,
    updated_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT organization_channel_settings_channel_check CHECK (((channel)::text = ANY ((ARRAY['telegram'::character varying, 'viber'::character varying, 'whatsapp'::character varying, 'sms'::character varying, 'mail'::character varying, 'push'::character varying])::text[])))
);

ALTER TABLE ONLY public.organization_channel_settings FORCE ROW LEVEL SECURITY;


--
-- Name: organization_channel_settings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.organization_channel_settings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: organization_channel_settings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.organization_channel_settings_id_seq OWNED BY public.organization_channel_settings.id;


--
-- Name: organization_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.organization_locales (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text,
    address character varying(255),
    city character varying(255)
);

ALTER TABLE ONLY public.organization_locales FORCE ROW LEVEL SECURITY;


--
-- Name: organization_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.organization_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: organization_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.organization_locales_id_seq OWNED BY public.organization_locales.id;


--
-- Name: organizations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.organizations (
    id bigint NOT NULL,
    parent_id bigint,
    name character varying(255) NOT NULL,
    slug character varying(255) NOT NULL,
    description text,
    address character varying(255),
    city character varying(255),
    country_code character(2),
    postal_code character varying(255),
    latitude numeric(10,7),
    longitude numeric(10,7),
    phone character varying(255),
    email character varying(255),
    website character varying(255),
    license_number character varying(255),
    vat_number character varying(255),
    fiscalization_jurisdiction character varying(10),
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    settings json,
    branding json,
    trial_ends_at timestamp(0) without time zone,
    subscription_ends_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    organization_type character varying(20) DEFAULT 'standalone'::character varying NOT NULL,
    plan_code character varying(40),
    plan_assigned_at timestamp(0) without time zone,
    city_id bigint,
    CONSTRAINT organizations_group_shape_check CHECK (((((organization_type)::text = 'headquarters'::text) AND (parent_id IS NULL)) OR (((organization_type)::text = ANY ((ARRAY['pharmacy'::character varying, 'clinic'::character varying])::text[])) AND (parent_id IS NOT NULL)) OR ((organization_type)::text = 'standalone'::text))),
    CONSTRAINT organizations_not_own_parent_check CHECK (((parent_id IS NULL) OR (parent_id <> id))),
    CONSTRAINT organizations_organization_type_check CHECK (((organization_type)::text = ANY ((ARRAY['standalone'::character varying, 'headquarters'::character varying, 'pharmacy'::character varying, 'clinic'::character varying])::text[]))),
    CONSTRAINT organizations_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'active'::character varying, 'suspended'::character varying, 'closed'::character varying])::text[])))
);

ALTER TABLE ONLY public.organizations FORCE ROW LEVEL SECURITY;


--
-- Name: organizations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.organizations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: organizations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.organizations_id_seq OWNED BY public.organizations.id;


--
-- Name: outbox_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.outbox_events (
    id bigint NOT NULL,
    organization_id bigint,
    event_type character varying(255) NOT NULL,
    aggregate_type character varying(255) NOT NULL,
    aggregate_id character varying(255),
    payload json NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    occurred_at timestamp(0) without time zone NOT NULL,
    processed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    attempts integer DEFAULT 0 NOT NULL,
    last_error text,
    CONSTRAINT outbox_events_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'processed'::character varying, 'failed'::character varying])::text[])))
);

ALTER TABLE ONLY public.outbox_events FORCE ROW LEVEL SECURITY;


--
-- Name: outbox_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.outbox_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: outbox_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.outbox_events_id_seq OWNED BY public.outbox_events.id;


--
-- Name: owner_account_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_account_requests (
    id bigint NOT NULL,
    kind character varying(16) NOT NULL,
    email_hash character(64) NOT NULL,
    email_encrypted text,
    token_hash character(64),
    status character varying(16) DEFAULT 'pending'::character varying NOT NULL,
    blocked_reason character varying(64),
    requested_at timestamp(0) without time zone NOT NULL,
    confirmed_at timestamp(0) without time zone,
    scheduled_for timestamp(0) without time zone,
    executed_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    result json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT owner_account_requests_kind_check CHECK (((kind)::text = ANY ((ARRAY['delete'::character varying, 'export'::character varying])::text[]))),
    CONSTRAINT owner_account_requests_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'scheduled'::character varying, 'blocked'::character varying, 'executed'::character varying, 'cancelled'::character varying, 'expired'::character varying])::text[])))
);


--
-- Name: owner_account_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_account_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_account_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_account_requests_id_seq OWNED BY public.owner_account_requests.id;


--
-- Name: owner_animal; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_animal (
    id bigint NOT NULL,
    owner_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    is_primary boolean DEFAULT false NOT NULL,
    permissions json,
    linked_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);

ALTER TABLE ONLY public.owner_animal FORCE ROW LEVEL SECURITY;


--
-- Name: owner_animal_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_animal_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_animal_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_animal_id_seq OWNED BY public.owner_animal.id;


--
-- Name: owner_channel_link_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_channel_link_tokens (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    created_by_user_id bigint,
    channel character varying(20) NOT NULL,
    token_hash character(64) NOT NULL,
    expires_at timestamp(0) with time zone NOT NULL,
    used_at timestamp(0) with time zone,
    created_at timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT owner_channel_link_tokens_channel_check CHECK (((channel)::text = ANY ((ARRAY['telegram'::character varying, 'viber'::character varying, 'whatsapp'::character varying])::text[])))
);

ALTER TABLE ONLY public.owner_channel_link_tokens FORCE ROW LEVEL SECURITY;


--
-- Name: owner_channel_link_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_channel_link_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_channel_link_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_channel_link_tokens_id_seq OWNED BY public.owner_channel_link_tokens.id;


--
-- Name: owner_channel_links; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_channel_links (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    channel character varying(20) NOT NULL,
    external_id text NOT NULL,
    external_hash character(64) NOT NULL,
    status character varying(12) DEFAULT 'active'::character varying NOT NULL,
    stopped_reason character varying(30),
    linked_at timestamp(0) with time zone NOT NULL,
    stopped_at timestamp(0) with time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT owner_channel_links_channel_check CHECK (((channel)::text = ANY ((ARRAY['telegram'::character varying, 'viber'::character varying, 'whatsapp'::character varying])::text[]))),
    CONSTRAINT owner_channel_links_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'stopped'::character varying])::text[])))
);

ALTER TABLE ONLY public.owner_channel_links FORCE ROW LEVEL SECURITY;


--
-- Name: owner_channel_links_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_channel_links_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_channel_links_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_channel_links_id_seq OWNED BY public.owner_channel_links.id;


--
-- Name: owner_devices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_devices (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    platform character varying(255) NOT NULL,
    token text NOT NULL,
    token_hash character varying(64) NOT NULL,
    last_seen_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT owner_devices_platform_check CHECK (((platform)::text = ANY ((ARRAY['android'::character varying, 'ios'::character varying, 'web'::character varying])::text[])))
);

ALTER TABLE ONLY public.owner_devices FORCE ROW LEVEL SECURITY;


--
-- Name: owner_devices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_devices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_devices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_devices_id_seq OWNED BY public.owner_devices.id;


--
-- Name: owner_favorites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_favorites (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    target_organization_id bigint NOT NULL,
    practitioner_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.owner_favorites FORCE ROW LEVEL SECURITY;


--
-- Name: owner_favorites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_favorites_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_favorites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_favorites_id_seq OWNED BY public.owner_favorites.id;


--
-- Name: owner_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_locales (
    id bigint NOT NULL,
    owner_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    first_name character varying(255),
    last_name character varying(255),
    address character varying(255),
    city character varying(255)
);

ALTER TABLE ONLY public.owner_locales FORCE ROW LEVEL SECURITY;


--
-- Name: owner_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_locales_id_seq OWNED BY public.owner_locales.id;


--
-- Name: owner_package_redemptions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_package_redemptions (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_package_id bigint NOT NULL,
    appointment_id bigint,
    redeemed_at timestamp(0) without time zone NOT NULL,
    reversed_at timestamp(0) without time zone,
    reversed_reason character varying(30),
    redeemed_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.owner_package_redemptions FORCE ROW LEVEL SECURITY;


--
-- Name: owner_package_redemptions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_package_redemptions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_package_redemptions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_package_redemptions_id_seq OWNED BY public.owner_package_redemptions.id;


--
-- Name: owner_packages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owner_packages (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    service_package_id bigint,
    name character varying(160) NOT NULL,
    service_ids json NOT NULL,
    sessions_total smallint NOT NULL,
    sessions_used smallint DEFAULT '0'::smallint NOT NULL,
    price_paid numeric(12,2),
    currency character(3) DEFAULT 'BAM'::bpchar NOT NULL,
    status character varying(20) DEFAULT 'pending_payment'::character varying NOT NULL,
    refundable boolean DEFAULT true NOT NULL,
    refund_window_days smallint,
    purchased_at timestamp(0) without time zone NOT NULL,
    activated_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    invoice_id bigint,
    refunded_at timestamp(0) without time zone,
    refund_amount numeric(12,2),
    created_by_user_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT owner_packages_sessions_check CHECK (((sessions_total > 0) AND (sessions_used >= 0) AND (sessions_used <= sessions_total))),
    CONSTRAINT owner_packages_status_check CHECK (((status)::text = ANY ((ARRAY['pending_payment'::character varying, 'active'::character varying, 'exhausted'::character varying, 'expired'::character varying, 'refunded'::character varying, 'cancelled'::character varying])::text[])))
);

ALTER TABLE ONLY public.owner_packages FORCE ROW LEVEL SECURITY;


--
-- Name: owner_packages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owner_packages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owner_packages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owner_packages_id_seq OWNED BY public.owner_packages.id;


--
-- Name: owners; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.owners (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    user_id bigint,
    first_name character varying(255) NOT NULL,
    last_name character varying(255) NOT NULL,
    email character varying(255),
    phone character varying(255),
    address character varying(255),
    city character varying(255),
    country_code character(2),
    postal_code character varying(255),
    tax_id character varying(255),
    preferences json,
    preferred_language character varying(10) DEFAULT 'bs'::character varying NOT NULL,
    marketing_opt_in boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    anonymized_at timestamp(0) without time zone,
    portal_password_hash character varying(255),
    city_id bigint
);

ALTER TABLE ONLY public.owners FORCE ROW LEVEL SECURITY;


--
-- Name: owners_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.owners_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: owners_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.owners_id_seq OWNED BY public.owners.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: payment_webhook_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment_webhook_events (
    id bigint NOT NULL,
    driver character varying(16) NOT NULL,
    event_id character varying(120) NOT NULL,
    payment_id bigint,
    outcome character varying(24) NOT NULL,
    received_at timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: payment_webhook_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_webhook_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_webhook_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_webhook_events_id_seq OWNED BY public.payment_webhook_events.id;


--
-- Name: payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payments (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    invoice_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    payment_number character varying(255) NOT NULL,
    amount numeric(12,2) NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    method character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    transaction_id character varying(255),
    provider character varying(255),
    provider_response json,
    paid_at timestamp(0) without time zone,
    metadata json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT payments_method_check CHECK (((method)::text = ANY ((ARRAY['cash'::character varying, 'card'::character varying, 'bank_transfer'::character varying, 'mobile'::character varying, 'insurance'::character varying, 'other'::character varying])::text[]))),
    CONSTRAINT payments_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'completed'::character varying, 'failed'::character varying, 'refunded'::character varying, 'cancelled'::character varying])::text[])))
);

ALTER TABLE ONLY public.payments FORCE ROW LEVEL SECURITY;


--
-- Name: payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payments_id_seq OWNED BY public.payments.id;


--
-- Name: personal_access_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name text NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personal_access_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;


--
-- Name: practitioner_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.practitioner_locales (
    id bigint NOT NULL,
    practitioner_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    first_name character varying(255),
    last_name character varying(255),
    title character varying(255),
    bio text
);

ALTER TABLE ONLY public.practitioner_locales FORCE ROW LEVEL SECURITY;


--
-- Name: practitioner_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.practitioner_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: practitioner_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.practitioner_locales_id_seq OWNED BY public.practitioner_locales.id;


--
-- Name: practitioners; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.practitioners (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    user_id bigint,
    first_name character varying(255) NOT NULL,
    last_name character varying(255) NOT NULL,
    title character varying(255),
    license_number character varying(255),
    license_status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    license_jurisdiction character varying(10),
    specialties json,
    languages json,
    provider_role character varying(255) NOT NULL,
    phone character varying(255),
    email character varying(255),
    avatar character varying(255),
    settings json,
    is_active boolean DEFAULT true NOT NULL,
    accepts_emergency boolean DEFAULT false NOT NULL,
    hired_at timestamp(0) without time zone,
    left_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    calendar_feed_token_hash character(64),
    calendar_feed_rotated_at timestamp(0) without time zone,
    CONSTRAINT practitioners_license_status_check CHECK (((license_status)::text = ANY ((ARRAY['pending'::character varying, 'verified'::character varying, 'rejected'::character varying, 'expired'::character varying, 'suspended'::character varying])::text[]))),
    CONSTRAINT practitioners_provider_role_check CHECK (((provider_role)::text = ANY ((ARRAY['vet'::character varying, 'vet_technician'::character varying, 'surgeon'::character varying, 'anesthesiologist'::character varying, 'specialist'::character varying, 'reception'::character varying, 'manager'::character varying])::text[])))
);

ALTER TABLE ONLY public.practitioners FORCE ROW LEVEL SECURITY;


--
-- Name: practitioners_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.practitioners_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: practitioners_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.practitioners_id_seq OWNED BY public.practitioners.id;


--
-- Name: promo_banners; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.promo_banners (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    title character varying(160) NOT NULL,
    body text,
    image_url character varying(500),
    link_url character varying(500),
    service_id bigint,
    starts_at timestamp(0) without time zone,
    ends_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.promo_banners FORCE ROW LEVEL SECURITY;


--
-- Name: promo_banners_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.promo_banners_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: promo_banners_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.promo_banners_id_seq OWNED BY public.promo_banners.id;


--
-- Name: recurrence_rules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.recurrence_rules (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    frequency character varying(255) NOT NULL,
    "interval" integer DEFAULT 1 NOT NULL,
    by_day json,
    by_month_day integer,
    start_date date NOT NULL,
    end_date date,
    max_occurrences integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.recurrence_rules FORCE ROW LEVEL SECURITY;


--
-- Name: recurrence_rules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.recurrence_rules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: recurrence_rules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.recurrence_rules_id_seq OWNED BY public.recurrence_rules.id;


--
-- Name: reproductive_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reproductive_events (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    farm_id bigint NOT NULL,
    herd_animal_id bigint NOT NULL,
    event_type character varying(255) NOT NULL,
    event_date date NOT NULL,
    expected_calving_date date,
    outcome character varying(255),
    sire_info character varying(255),
    recorded_by bigint,
    notes text,
    owner_visible boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT reproductive_events_event_type_check CHECK (((event_type)::text = ANY ((ARRAY['insemination'::character varying, 'pregnancy_check'::character varying, 'calving'::character varying, 'abortion'::character varying])::text[])))
);

ALTER TABLE ONLY public.reproductive_events FORCE ROW LEVEL SECURITY;


--
-- Name: reproductive_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reproductive_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reproductive_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reproductive_events_id_seq OWNED BY public.reproductive_events.id;


--
-- Name: review_helpful_votes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.review_helpful_votes (
    id bigint NOT NULL,
    review_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    is_helpful boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.review_helpful_votes FORCE ROW LEVEL SECURITY;


--
-- Name: review_helpful_votes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.review_helpful_votes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: review_helpful_votes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.review_helpful_votes_id_seq OWNED BY public.review_helpful_votes.id;


--
-- Name: reviews; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reviews (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    directory_listing_id bigint,
    owner_id bigint NOT NULL,
    animal_id bigint,
    appointment_id bigint,
    rating smallint NOT NULL,
    comment text,
    ratings_breakdown jsonb,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    is_verified boolean DEFAULT false NOT NULL,
    is_anonymous boolean DEFAULT false NOT NULL,
    responded_by bigint,
    response text,
    responded_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT reviews_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'published'::character varying, 'rejected'::character varying, 'flagged'::character varying])::text[])))
);

ALTER TABLE ONLY public.reviews FORCE ROW LEVEL SECURITY;


--
-- Name: reviews_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reviews_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reviews_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reviews_id_seq OWNED BY public.reviews.id;


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    key character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    description text,
    permissions json,
    is_system boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.roles FORCE ROW LEVEL SECURITY;


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: room_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.room_locales (
    id bigint NOT NULL,
    room_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text
);

ALTER TABLE ONLY public.room_locales FORCE ROW LEVEL SECURITY;


--
-- Name: room_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.room_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: room_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.room_locales_id_seq OWNED BY public.room_locales.id;


--
-- Name: rooms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rooms (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    type character varying(255) NOT NULL,
    capacity integer DEFAULT 1 NOT NULL,
    equipment json,
    is_active boolean DEFAULT true NOT NULL,
    requires_sterilization boolean DEFAULT false NOT NULL,
    sterilization_duration_minutes integer DEFAULT 30 NOT NULL,
    settings json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT rooms_type_check CHECK (((type)::text = ANY ((ARRAY['exam'::character varying, 'surgery'::character varying, 'hospitalization'::character varying, 'imaging'::character varying, 'lab'::character varying, 'treatment'::character varying, 'isolation'::character varying, 'recovery'::character varying, 'dental'::character varying, 'ultrasound'::character varying, 'endoscopy'::character varying])::text[])))
);

ALTER TABLE ONLY public.rooms FORCE ROW LEVEL SECURITY;


--
-- Name: rooms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rooms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rooms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rooms_id_seq OWNED BY public.rooms.id;


--
-- Name: schedules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.schedules (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    practitioner_id bigint,
    room_id bigint,
    name character varying(255) NOT NULL,
    day_of_week smallint NOT NULL,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    slot_interval_minutes character varying(255) DEFAULT '15'::character varying NOT NULL,
    booking_modes json,
    service_types json,
    is_active boolean DEFAULT true NOT NULL,
    effective_from date,
    effective_until date,
    exceptions json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT schedules_slot_interval_minutes_check CHECK (((slot_interval_minutes)::text = ANY ((ARRAY['5'::character varying, '10'::character varying, '15'::character varying, '20'::character varying, '30'::character varying, '60'::character varying])::text[])))
);

ALTER TABLE ONLY public.schedules FORCE ROW LEVEL SECURITY;


--
-- Name: schedules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.schedules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: schedules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.schedules_id_seq OWNED BY public.schedules.id;


--
-- Name: service_locales; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.service_locales (
    id bigint NOT NULL,
    service_id bigint NOT NULL,
    locale character varying(10) NOT NULL,
    name character varying(255),
    description text
);

ALTER TABLE ONLY public.service_locales FORCE ROW LEVEL SECURITY;


--
-- Name: service_locales_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.service_locales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: service_locales_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.service_locales_id_seq OWNED BY public.service_locales.id;


--
-- Name: service_packages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.service_packages (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    name character varying(160) NOT NULL,
    description text,
    service_ids json NOT NULL,
    sessions smallint NOT NULL,
    price numeric(12,2),
    currency character(3) DEFAULT 'BAM'::bpchar NOT NULL,
    vat_rate numeric(5,2),
    validity_days smallint,
    refundable boolean DEFAULT true NOT NULL,
    refund_window_days smallint,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT service_packages_price_check CHECK (((price IS NULL) OR (price >= (0)::numeric))),
    CONSTRAINT service_packages_sessions_check CHECK ((sessions > 0))
);

ALTER TABLE ONLY public.service_packages FORCE ROW LEVEL SECURITY;


--
-- Name: service_packages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.service_packages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: service_packages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.service_packages_id_seq OWNED BY public.service_packages.id;


--
-- Name: service_pricing; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.service_pricing (
    id bigint NOT NULL,
    service_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    base_price numeric(12,2) NOT NULL,
    currency character varying(3) DEFAULT 'BAM'::character varying NOT NULL,
    vat_rate numeric(5,2) DEFAULT '17'::numeric NOT NULL,
    price_modifiers json,
    effective_from date NOT NULL,
    effective_until date,
    is_default boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.service_pricing FORCE ROW LEVEL SECURITY;


--
-- Name: service_pricing_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.service_pricing_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: service_pricing_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.service_pricing_id_seq OWNED BY public.service_pricing.id;


--
-- Name: service_resources; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.service_resources (
    id bigint NOT NULL,
    service_id bigint NOT NULL,
    resource_type character varying(255) NOT NULL,
    resource_id bigint NOT NULL,
    role character varying(255),
    is_required boolean DEFAULT true NOT NULL,
    quantity integer DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.service_resources FORCE ROW LEVEL SECURITY;


--
-- Name: service_resources_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.service_resources_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: service_resources_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.service_resources_id_seq OWNED BY public.service_resources.id;


--
-- Name: services; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.services (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    code character varying(50),
    name character varying(255) NOT NULL,
    description text,
    type character varying(255) NOT NULL,
    booking_mode character varying(255) DEFAULT 'indirect'::character varying NOT NULL,
    duration_minutes integer DEFAULT 15 NOT NULL,
    buffer_before_minutes integer DEFAULT 5 NOT NULL,
    buffer_after_minutes integer DEFAULT 5 NOT NULL,
    required_resources json,
    required_practitioner_roles json,
    allowed_species json,
    contraindicated_conditions json,
    requires_consent boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    is_emergency boolean DEFAULT false NOT NULL,
    is_surgery boolean DEFAULT false NOT NULL,
    is_hospitalization boolean DEFAULT false NOT NULL,
    settings json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    deposit_mode character varying(10) DEFAULT 'none'::character varying NOT NULL,
    deposit_value numeric(12,2),
    deposit_due_hours smallint,
    deposit_refund_hours smallint,
    deposit_forfeit_on_no_show boolean DEFAULT true NOT NULL,
    CONSTRAINT services_booking_mode_check CHECK (((booking_mode)::text = ANY ((ARRAY['direct'::character varying, 'indirect'::character varying, 'staff_only'::character varying, 'emergency'::character varying, 'surgery'::character varying, 'hospitalization'::character varying])::text[]))),
    CONSTRAINT services_deposit_mode_check CHECK (((deposit_mode)::text = ANY ((ARRAY['none'::character varying, 'fixed'::character varying, 'percent'::character varying])::text[]))),
    CONSTRAINT services_deposit_value_check CHECK ((((deposit_mode)::text = 'none'::text) OR ((deposit_value IS NOT NULL) AND (deposit_value > (0)::numeric) AND (((deposit_mode)::text <> 'percent'::text) OR (deposit_value <= (100)::numeric))))),
    CONSTRAINT services_type_check CHECK (((type)::text = ANY ((ARRAY['consultation'::character varying, 'vaccination'::character varying, 'surgery'::character varying, 'hospitalization'::character varying, 'emergency'::character varying, 'imaging'::character varying, 'dental'::character varying, 'lab'::character varying, 'telemedicine'::character varying, 'euthanasia'::character varying])::text[])))
);

ALTER TABLE ONLY public.services FORCE ROW LEVEL SECURITY;


--
-- Name: services_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.services_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: services_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.services_id_seq OWNED BY public.services.id;


--
-- Name: species; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.species (
    id bigint NOT NULL,
    code character varying(20) NOT NULL,
    category character varying(255) NOT NULL,
    name json,
    vital_ranges json,
    vaccination_protocols json,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT species_category_check CHECK (((category)::text = ANY ((ARRAY['companion'::character varying, 'equine'::character varying, 'livestock'::character varying, 'exotic'::character varying, 'wildlife'::character varying])::text[])))
);

ALTER TABLE ONLY public.species FORCE ROW LEVEL SECURITY;


--
-- Name: species_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.species_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: species_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.species_id_seq OWNED BY public.species.id;


--
-- Name: stock_transfers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_transfers (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    receiver_organization_id bigint NOT NULL,
    reference uuid NOT NULL,
    source_warehouse_id bigint NOT NULL,
    status character varying(20) DEFAULT 'shipped'::character varying NOT NULL,
    lines jsonb DEFAULT '[]'::jsonb NOT NULL,
    note text,
    shipped_by bigint NOT NULL,
    shipped_at timestamp(0) with time zone NOT NULL,
    destination_warehouse_id bigint,
    received_by bigint,
    received_at timestamp(0) with time zone,
    receipt jsonb,
    receipt_note text,
    closed_by bigint,
    closed_at timestamp(0) with time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT stock_transfers_lines_check CHECK ((jsonb_typeof(lines) = 'array'::text)),
    CONSTRAINT stock_transfers_parties_differ CHECK ((organization_id <> receiver_organization_id)),
    CONSTRAINT stock_transfers_status_check CHECK (((status)::text = ANY ((ARRAY['shipped'::character varying, 'received'::character varying, 'rejected'::character varying, 'cancelled'::character varying, 'returned'::character varying])::text[])))
);

ALTER TABLE ONLY public.stock_transfers FORCE ROW LEVEL SECURITY;


--
-- Name: stock_transfers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_transfers_id_seq OWNED BY public.stock_transfers.id;


--
-- Name: subscription_payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.subscription_payments (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    plan_code character varying(100) NOT NULL,
    period_months smallint DEFAULT 1 NOT NULL,
    driver character varying(16) NOT NULL,
    status character varying(12) DEFAULT 'pending'::character varying NOT NULL,
    amount_minor bigint NOT NULL,
    currency character(3) NOT NULL,
    reference_number character varying(40) NOT NULL,
    provider_reference character varying(120),
    due_on date,
    paid_at timestamp with time zone,
    confirmed_by_user_id bigint,
    confirmation_note text,
    last_reminded_at timestamp with time zone,
    refunded_amount_minor bigint DEFAULT 0 NOT NULL,
    created_by_user_id bigint,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT subscription_payments_amount_minor_check CHECK ((amount_minor > 0)),
    CONSTRAINT subscription_payments_driver_check CHECK (((driver)::text = ANY ((ARRAY['manual'::character varying, 'monri'::character varying, 'stripe'::character varying])::text[]))),
    CONSTRAINT subscription_payments_period_months_check CHECK (((period_months >= 1) AND (period_months <= 24))),
    CONSTRAINT subscription_payments_refunded_amount_minor_check CHECK ((refunded_amount_minor >= 0)),
    CONSTRAINT subscription_payments_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'paid'::character varying, 'failed'::character varying, 'cancelled'::character varying, 'refunded'::character varying])::text[])))
);

ALTER TABLE ONLY public.subscription_payments FORCE ROW LEVEL SECURITY;


--
-- Name: subscription_payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.subscription_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: subscription_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.subscription_payments_id_seq OWNED BY public.subscription_payments.id;


--
-- Name: surgery_records; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.surgery_records (
    id bigint NOT NULL,
    clinical_record_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    surgeon_id bigint NOT NULL,
    assistant_id bigint,
    anesthetist_id bigint,
    procedure_name character varying(255) NOT NULL,
    procedure_code character varying(255),
    wound_class character varying(255),
    indication text,
    description text,
    findings text,
    complications text,
    specimens json,
    implants json,
    drugs_administered json,
    started_at timestamp(0) without time zone NOT NULL,
    ended_at timestamp(0) without time zone,
    duration_minutes integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT surgery_records_wound_class_check CHECK (((wound_class)::text = ANY ((ARRAY['clean'::character varying, 'clean_contaminated'::character varying, 'contaminated'::character varying, 'dirty'::character varying])::text[])))
);

ALTER TABLE ONLY public.surgery_records FORCE ROW LEVEL SECURITY;


--
-- Name: surgery_records_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.surgery_records_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: surgery_records_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.surgery_records_id_seq OWNED BY public.surgery_records.id;


--
-- Name: user_organizations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_organizations (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    organization_id bigint NOT NULL,
    roles json,
    permissions json,
    is_default boolean DEFAULT false NOT NULL,
    joined_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    left_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.user_organizations FORCE ROW LEVEL SECURITY;


--
-- Name: user_organizations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_organizations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_organizations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_organizations_id_seq OWNED BY public.user_organizations.id;


--
-- Name: user_roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.user_roles (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    organization_id bigint,
    role_id bigint NOT NULL
);

ALTER TABLE ONLY public.user_roles FORCE ROW LEVEL SECURITY;


--
-- Name: user_roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.user_roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: user_roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.user_roles_id_seq OWNED BY public.user_roles.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at character varying(255),
    password character varying(255) NOT NULL,
    first_name character varying(255) NOT NULL,
    last_name character varying(255) NOT NULL,
    phone character varying(255),
    avatar character varying(255),
    status character varying(255) DEFAULT 'active'::character varying NOT NULL,
    preferences json,
    last_login_at timestamp(0) without time zone,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    totp_secret text,
    totp_confirmed_at timestamp(0) without time zone,
    CONSTRAINT users_status_check CHECK (((status)::text = ANY ((ARRAY['active'::character varying, 'inactive'::character varying, 'suspended'::character varying])::text[])))
);

ALTER TABLE ONLY public.users FORCE ROW LEVEL SECURITY;


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: vaccination_certificates; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vaccination_certificates (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    certificate_number character varying(255) NOT NULL,
    certificate_type character varying(255) NOT NULL,
    vaccinations_included json NOT NULL,
    data json,
    qr_code_hash character varying(255),
    pdf_path character varying(255),
    issued_at timestamp(0) without time zone NOT NULL,
    expires_at timestamp(0) without time zone,
    status character varying(255) DEFAULT 'valid'::character varying NOT NULL,
    issued_by bigint NOT NULL,
    revocation_reason text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT vaccination_certificates_status_check CHECK (((status)::text = ANY ((ARRAY['valid'::character varying, 'revoked'::character varying, 'expired'::character varying])::text[])))
);

ALTER TABLE ONLY public.vaccination_certificates FORCE ROW LEVEL SECURITY;


--
-- Name: vaccination_certificates_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vaccination_certificates_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vaccination_certificates_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vaccination_certificates_id_seq OWNED BY public.vaccination_certificates.id;


--
-- Name: vaccination_reminders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vaccination_reminders (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    vaccination_id bigint,
    vaccine_id bigint NOT NULL,
    due_date date NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    sent_channels json,
    sent_at timestamp(0) without time zone,
    completed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT vaccination_reminders_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'sent'::character varying, 'completed'::character varying, 'cancelled'::character varying, 'overdue'::character varying])::text[])))
);

ALTER TABLE ONLY public.vaccination_reminders FORCE ROW LEVEL SECURITY;


--
-- Name: vaccination_reminders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vaccination_reminders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vaccination_reminders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vaccination_reminders_id_seq OWNED BY public.vaccination_reminders.id;


--
-- Name: vaccinations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vaccinations (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    encounter_id bigint,
    vaccine_id bigint NOT NULL,
    batch_id bigint,
    administered_by bigint NOT NULL,
    route character varying(255) NOT NULL,
    site character varying(255),
    dose_given numeric(8,3),
    dose_unit character varying(255),
    administered_at timestamp(0) without time zone NOT NULL,
    next_due_at date,
    certificate_number character varying(255),
    certificate_data json,
    certificate_qr_hash character varying(255),
    is_booster boolean DEFAULT false NOT NULL,
    adverse_reaction text,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT vaccinations_route_check CHECK (((route)::text = ANY ((ARRAY['SC'::character varying, 'IM'::character varying, 'IN'::character varying, 'ORAL'::character varying])::text[])))
);

ALTER TABLE ONLY public.vaccinations FORCE ROW LEVEL SECURITY;


--
-- Name: vaccinations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vaccinations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vaccinations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vaccinations_id_seq OWNED BY public.vaccinations.id;


--
-- Name: vaccines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vaccines (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(255) NOT NULL,
    name_localized jsonb,
    manufacturer character varying(255),
    atc_vet_code character varying(255),
    target_species jsonb,
    target_diseases jsonb,
    route character varying(255) NOT NULL,
    dose_volume character varying(255),
    schedule jsonb,
    is_core boolean DEFAULT false NOT NULL,
    requires_cold_chain boolean DEFAULT true NOT NULL,
    shelf_life_months integer,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT vaccines_route_check CHECK (((route)::text = ANY ((ARRAY['SC'::character varying, 'IM'::character varying, 'IN'::character varying, 'ORAL'::character varying])::text[])))
);

ALTER TABLE ONLY public.vaccines FORCE ROW LEVEL SECURITY;


--
-- Name: vaccines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vaccines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vaccines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vaccines_id_seq OWNED BY public.vaccines.id;


--
-- Name: vital_signs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vital_signs (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    encounter_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    recorded_by bigint,
    recorded_at timestamp(0) without time zone NOT NULL,
    temperature_c numeric(4,1),
    heart_rate integer,
    respiratory_rate integer,
    blood_pressure character varying(255),
    spo2 integer,
    weight_kg numeric(6,2),
    bcs character varying(255),
    pain_score character varying(255),
    capillary_refill json,
    mucous_membranes json,
    additional json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.vital_signs FORCE ROW LEVEL SECURITY;


--
-- Name: vital_signs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vital_signs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vital_signs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vital_signs_id_seq OWNED BY public.vital_signs.id;


--
-- Name: waitlist; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.waitlist (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    animal_id bigint NOT NULL,
    owner_id bigint NOT NULL,
    service_id bigint NOT NULL,
    preferred_practitioner_id bigint,
    preferred_date_from date NOT NULL,
    preferred_date_to date,
    preferred_time_windows json,
    urgency character varying(255) DEFAULT 'routine'::character varying NOT NULL,
    status character varying(255) DEFAULT 'waiting'::character varying NOT NULL,
    "position" integer,
    notified_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    booked_at timestamp(0) without time zone,
    booked_appointment_id bigint,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT waitlist_status_check CHECK (((status)::text = ANY ((ARRAY['waiting'::character varying, 'notified'::character varying, 'booked'::character varying, 'expired'::character varying, 'cancelled'::character varying])::text[]))),
    CONSTRAINT waitlist_urgency_check CHECK (((urgency)::text = ANY ((ARRAY['routine'::character varying, 'soon'::character varying, 'urgent'::character varying])::text[])))
);

ALTER TABLE ONLY public.waitlist FORCE ROW LEVEL SECURITY;


--
-- Name: waitlist_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.waitlist_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: waitlist_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.waitlist_id_seq OWNED BY public.waitlist.id;


--
-- Name: warehouses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.warehouses (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    code character varying(50) NOT NULL,
    kind character varying(20) DEFAULT 'unit'::character varying NOT NULL,
    is_default boolean DEFAULT false NOT NULL,
    is_active boolean DEFAULT true NOT NULL,
    address character varying(255),
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT warehouses_kind_check CHECK (((kind)::text = ANY ((ARRAY['central'::character varying, 'pharmacy'::character varying, 'unit'::character varying])::text[])))
);

ALTER TABLE ONLY public.warehouses FORCE ROW LEVEL SECURITY;


--
-- Name: warehouses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.warehouses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: warehouses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.warehouses_id_seq OWNED BY public.warehouses.id;


--
-- Name: withdrawal_confirmations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.withdrawal_confirmations (
    id bigint NOT NULL,
    organization_id bigint NOT NULL,
    farm_id bigint NOT NULL,
    farm_herd_id bigint,
    animal_id bigint,
    product_key character varying(255) NOT NULL,
    product_name character varying(255),
    rule_version character varying(255) NOT NULL,
    rule_version_verified boolean DEFAULT false NOT NULL,
    administered_at timestamp(0) without time zone NOT NULL,
    meat_until timestamp(0) without time zone NOT NULL,
    milk_until timestamp(0) without time zone,
    eggs_until timestamp(0) without time zone,
    confirmed_by bigint NOT NULL,
    confirmed_at timestamp(0) without time zone NOT NULL,
    notes text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

ALTER TABLE ONLY public.withdrawal_confirmations FORCE ROW LEVEL SECURITY;


--
-- Name: withdrawal_confirmations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.withdrawal_confirmations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: withdrawal_confirmations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.withdrawal_confirmations_id_seq OWNED BY public.withdrawal_confirmations.id;


--
-- Name: withdrawal_rule_catalogues; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.withdrawal_rule_catalogues (
    id bigint NOT NULL,
    version character varying(255) NOT NULL,
    status character varying(255) DEFAULT 'pending_verification'::character varying NOT NULL,
    rules json NOT NULL,
    source_reference character varying(255),
    verified_at timestamp(0) without time zone,
    verified_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT withdrawal_rule_catalogues_status_check CHECK (((status)::text = ANY ((ARRAY['pending_verification'::character varying, 'active'::character varying, 'retired'::character varying])::text[])))
);


--
-- Name: withdrawal_rule_catalogues_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.withdrawal_rule_catalogues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: withdrawal_rule_catalogues_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.withdrawal_rule_catalogues_id_seq OWNED BY public.withdrawal_rule_catalogues.id;


--
-- Name: audit_logs_default; Type: TABLE ATTACH; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs ATTACH PARTITION public.audit_logs_default DEFAULT;


--
-- Name: absences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences ALTER COLUMN id SET DEFAULT nextval('public.absences_id_seq'::regclass);


--
-- Name: ai_usage_daily id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ai_usage_daily ALTER COLUMN id SET DEFAULT nextval('public.ai_usage_daily_id_seq'::regclass);


--
-- Name: anesthesia_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records ALTER COLUMN id SET DEFAULT nextval('public.anesthesia_records_id_seq'::regclass);


--
-- Name: animal_allergies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_allergies ALTER COLUMN id SET DEFAULT nextval('public.animal_allergies_id_seq'::regclass);


--
-- Name: animal_identities id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_identities ALTER COLUMN id SET DEFAULT nextval('public.animal_identities_id_seq'::regclass);


--
-- Name: animal_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_locales ALTER COLUMN id SET DEFAULT nextval('public.animal_locales_id_seq'::regclass);


--
-- Name: animal_owner_profiles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles ALTER COLUMN id SET DEFAULT nextval('public.animal_owner_profiles_id_seq'::regclass);


--
-- Name: animal_public_profiles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles ALTER COLUMN id SET DEFAULT nextval('public.animal_public_profiles_id_seq'::regclass);


--
-- Name: animal_weights id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_weights ALTER COLUMN id SET DEFAULT nextval('public.animal_weights_id_seq'::regclass);


--
-- Name: animals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals ALTER COLUMN id SET DEFAULT nextval('public.animals_id_seq'::regclass);


--
-- Name: api_keys id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys ALTER COLUMN id SET DEFAULT nextval('public.api_keys_id_seq'::regclass);


--
-- Name: appointment_deposits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits ALTER COLUMN id SET DEFAULT nextval('public.appointment_deposits_id_seq'::regclass);


--
-- Name: appointment_resources id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_resources ALTER COLUMN id SET DEFAULT nextval('public.appointment_resources_id_seq'::regclass);


--
-- Name: appointments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments ALTER COLUMN id SET DEFAULT nextval('public.appointments_id_seq'::regclass);


--
-- Name: audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs ALTER COLUMN id SET DEFAULT nextval('public.audit_logs_id_seq'::regclass);


--
-- Name: breeds id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.breeds ALTER COLUMN id SET DEFAULT nextval('public.breeds_id_seq'::regclass);


--
-- Name: channel_webhook_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.channel_webhook_events ALTER COLUMN id SET DEFAULT nextval('public.channel_webhook_events_id_seq'::regclass);


--
-- Name: clinical_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records ALTER COLUMN id SET DEFAULT nextval('public.clinical_records_id_seq'::regclass);


--
-- Name: consent_audit_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consent_audit_log ALTER COLUMN id SET DEFAULT nextval('public.consent_audit_log_id_seq'::regclass);


--
-- Name: consents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents ALTER COLUMN id SET DEFAULT nextval('public.consents_id_seq'::regclass);


--
-- Name: data_sharing_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests ALTER COLUMN id SET DEFAULT nextval('public.data_sharing_requests_id_seq'::regclass);


--
-- Name: deworming id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming ALTER COLUMN id SET DEFAULT nextval('public.deworming_id_seq'::regclass);


--
-- Name: directory_claim_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_claim_requests ALTER COLUMN id SET DEFAULT nextval('public.directory_claim_requests_id_seq'::regclass);


--
-- Name: directory_correction_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_correction_requests ALTER COLUMN id SET DEFAULT nextval('public.directory_correction_requests_id_seq'::regclass);


--
-- Name: directory_listing_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listing_locales ALTER COLUMN id SET DEFAULT nextval('public.directory_listing_locales_id_seq'::regclass);


--
-- Name: directory_listings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listings ALTER COLUMN id SET DEFAULT nextval('public.directory_listings_id_seq'::regclass);


--
-- Name: directory_profiles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_profiles ALTER COLUMN id SET DEFAULT nextval('public.directory_profiles_id_seq'::regclass);


--
-- Name: document_shares id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_shares ALTER COLUMN id SET DEFAULT nextval('public.document_shares_id_seq'::regclass);


--
-- Name: documents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents ALTER COLUMN id SET DEFAULT nextval('public.documents_id_seq'::regclass);


--
-- Name: emergency_cases id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases ALTER COLUMN id SET DEFAULT nextval('public.emergency_cases_id_seq'::regclass);


--
-- Name: emergency_duty_shifts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_duty_shifts ALTER COLUMN id SET DEFAULT nextval('public.emergency_duty_shifts_id_seq'::regclass);


--
-- Name: emergency_routing_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_routing_log ALTER COLUMN id SET DEFAULT nextval('public.emergency_routing_log_id_seq'::regclass);


--
-- Name: encounters id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters ALTER COLUMN id SET DEFAULT nextval('public.encounters_id_seq'::regclass);


--
-- Name: farm_herds id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farm_herds ALTER COLUMN id SET DEFAULT nextval('public.farm_herds_id_seq'::regclass);


--
-- Name: farms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farms ALTER COLUMN id SET DEFAULT nextval('public.farms_id_seq'::regclass);


--
-- Name: fiscal_item_codes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_item_codes ALTER COLUMN id SET DEFAULT nextval('public.fiscal_item_codes_id_seq'::regclass);


--
-- Name: fiscal_outbox id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox ALTER COLUMN id SET DEFAULT nextval('public.fiscal_outbox_id_seq'::regclass);


--
-- Name: fiscal_receipts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts ALTER COLUMN id SET DEFAULT nextval('public.fiscal_receipts_id_seq'::regclass);


--
-- Name: fiscal_settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_settings ALTER COLUMN id SET DEFAULT nextval('public.fiscal_settings_id_seq'::regclass);


--
-- Name: fiscalization_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscalization_log ALTER COLUMN id SET DEFAULT nextval('public.fiscalization_log_id_seq'::regclass);


--
-- Name: geo_cities id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_cities ALTER COLUMN id SET DEFAULT nextval('public.geo_cities_id_seq'::regclass);


--
-- Name: geo_regions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_regions ALTER COLUMN id SET DEFAULT nextval('public.geo_regions_id_seq'::regclass);


--
-- Name: herd_animals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals ALTER COLUMN id SET DEFAULT nextval('public.herd_animals_id_seq'::regclass);


--
-- Name: herd_health_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events ALTER COLUMN id SET DEFAULT nextval('public.herd_health_events_id_seq'::regclass);


--
-- Name: hospitalization_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records ALTER COLUMN id SET DEFAULT nextval('public.hospitalization_records_id_seq'::regclass);


--
-- Name: inventory_batches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_batches ALTER COLUMN id SET DEFAULT nextval('public.inventory_batches_id_seq'::regclass);


--
-- Name: inventory_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_items ALTER COLUMN id SET DEFAULT nextval('public.inventory_items_id_seq'::regclass);


--
-- Name: inventory_movements id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements ALTER COLUMN id SET DEFAULT nextval('public.inventory_movements_id_seq'::regclass);


--
-- Name: inventory_suppliers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_suppliers ALTER COLUMN id SET DEFAULT nextval('public.inventory_suppliers_id_seq'::regclass);


--
-- Name: invoices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices ALTER COLUMN id SET DEFAULT nextval('public.invoices_id_seq'::regclass);


--
-- Name: lab_results id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results ALTER COLUMN id SET DEFAULT nextval('public.lab_results_id_seq'::regclass);


--
-- Name: lab_samples id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples ALTER COLUMN id SET DEFAULT nextval('public.lab_samples_id_seq'::regclass);


--
-- Name: lost_pet_reports id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports ALTER COLUMN id SET DEFAULT nextval('public.lost_pet_reports_id_seq'::regclass);


--
-- Name: mail_rotation_stats id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mail_rotation_stats ALTER COLUMN id SET DEFAULT nextval('public.mail_rotation_stats_id_seq'::regclass);


--
-- Name: marketing_consents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents ALTER COLUMN id SET DEFAULT nextval('public.marketing_consents_id_seq'::regclass);


--
-- Name: marketplace_item_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_item_locales ALTER COLUMN id SET DEFAULT nextval('public.marketplace_item_locales_id_seq'::regclass);


--
-- Name: marketplace_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_items ALTER COLUMN id SET DEFAULT nextval('public.marketplace_items_id_seq'::regclass);


--
-- Name: medications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications ALTER COLUMN id SET DEFAULT nextval('public.medications_id_seq'::regclass);


--
-- Name: memberships id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.memberships ALTER COLUMN id SET DEFAULT nextval('public.memberships_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: notification_templates id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notification_templates ALTER COLUMN id SET DEFAULT nextval('public.notification_templates_id_seq'::regclass);


--
-- Name: notifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications ALTER COLUMN id SET DEFAULT nextval('public.notifications_id_seq'::regclass);


--
-- Name: organization_channel_settings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_channel_settings ALTER COLUMN id SET DEFAULT nextval('public.organization_channel_settings_id_seq'::regclass);


--
-- Name: organization_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_locales ALTER COLUMN id SET DEFAULT nextval('public.organization_locales_id_seq'::regclass);


--
-- Name: organizations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations ALTER COLUMN id SET DEFAULT nextval('public.organizations_id_seq'::regclass);


--
-- Name: outbox_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.outbox_events ALTER COLUMN id SET DEFAULT nextval('public.outbox_events_id_seq'::regclass);


--
-- Name: owner_account_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_account_requests ALTER COLUMN id SET DEFAULT nextval('public.owner_account_requests_id_seq'::regclass);


--
-- Name: owner_animal id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_animal ALTER COLUMN id SET DEFAULT nextval('public.owner_animal_id_seq'::regclass);


--
-- Name: owner_channel_link_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens ALTER COLUMN id SET DEFAULT nextval('public.owner_channel_link_tokens_id_seq'::regclass);


--
-- Name: owner_channel_links id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_links ALTER COLUMN id SET DEFAULT nextval('public.owner_channel_links_id_seq'::regclass);


--
-- Name: owner_devices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_devices ALTER COLUMN id SET DEFAULT nextval('public.owner_devices_id_seq'::regclass);


--
-- Name: owner_favorites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites ALTER COLUMN id SET DEFAULT nextval('public.owner_favorites_id_seq'::regclass);


--
-- Name: owner_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_locales ALTER COLUMN id SET DEFAULT nextval('public.owner_locales_id_seq'::regclass);


--
-- Name: owner_package_redemptions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions ALTER COLUMN id SET DEFAULT nextval('public.owner_package_redemptions_id_seq'::regclass);


--
-- Name: owner_packages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages ALTER COLUMN id SET DEFAULT nextval('public.owner_packages_id_seq'::regclass);


--
-- Name: owners id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners ALTER COLUMN id SET DEFAULT nextval('public.owners_id_seq'::regclass);


--
-- Name: payment_webhook_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_webhook_events ALTER COLUMN id SET DEFAULT nextval('public.payment_webhook_events_id_seq'::regclass);


--
-- Name: payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments ALTER COLUMN id SET DEFAULT nextval('public.payments_id_seq'::regclass);


--
-- Name: personal_access_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);


--
-- Name: practitioner_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioner_locales ALTER COLUMN id SET DEFAULT nextval('public.practitioner_locales_id_seq'::regclass);


--
-- Name: practitioners id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioners ALTER COLUMN id SET DEFAULT nextval('public.practitioners_id_seq'::regclass);


--
-- Name: promo_banners id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_banners ALTER COLUMN id SET DEFAULT nextval('public.promo_banners_id_seq'::regclass);


--
-- Name: recurrence_rules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurrence_rules ALTER COLUMN id SET DEFAULT nextval('public.recurrence_rules_id_seq'::regclass);


--
-- Name: reproductive_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events ALTER COLUMN id SET DEFAULT nextval('public.reproductive_events_id_seq'::regclass);


--
-- Name: review_helpful_votes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review_helpful_votes ALTER COLUMN id SET DEFAULT nextval('public.review_helpful_votes_id_seq'::regclass);


--
-- Name: reviews id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews ALTER COLUMN id SET DEFAULT nextval('public.reviews_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: room_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.room_locales ALTER COLUMN id SET DEFAULT nextval('public.room_locales_id_seq'::regclass);


--
-- Name: rooms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rooms ALTER COLUMN id SET DEFAULT nextval('public.rooms_id_seq'::regclass);


--
-- Name: schedules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules ALTER COLUMN id SET DEFAULT nextval('public.schedules_id_seq'::regclass);


--
-- Name: service_locales id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_locales ALTER COLUMN id SET DEFAULT nextval('public.service_locales_id_seq'::regclass);


--
-- Name: service_packages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_packages ALTER COLUMN id SET DEFAULT nextval('public.service_packages_id_seq'::regclass);


--
-- Name: service_pricing id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_pricing ALTER COLUMN id SET DEFAULT nextval('public.service_pricing_id_seq'::regclass);


--
-- Name: service_resources id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_resources ALTER COLUMN id SET DEFAULT nextval('public.service_resources_id_seq'::regclass);


--
-- Name: services id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services ALTER COLUMN id SET DEFAULT nextval('public.services_id_seq'::regclass);


--
-- Name: species id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.species ALTER COLUMN id SET DEFAULT nextval('public.species_id_seq'::regclass);


--
-- Name: stock_transfers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers ALTER COLUMN id SET DEFAULT nextval('public.stock_transfers_id_seq'::regclass);


--
-- Name: subscription_payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments ALTER COLUMN id SET DEFAULT nextval('public.subscription_payments_id_seq'::regclass);


--
-- Name: surgery_records id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records ALTER COLUMN id SET DEFAULT nextval('public.surgery_records_id_seq'::regclass);


--
-- Name: user_organizations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_organizations ALTER COLUMN id SET DEFAULT nextval('public.user_organizations_id_seq'::regclass);


--
-- Name: user_roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles ALTER COLUMN id SET DEFAULT nextval('public.user_roles_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: vaccination_certificates id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates ALTER COLUMN id SET DEFAULT nextval('public.vaccination_certificates_id_seq'::regclass);


--
-- Name: vaccination_reminders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders ALTER COLUMN id SET DEFAULT nextval('public.vaccination_reminders_id_seq'::regclass);


--
-- Name: vaccinations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations ALTER COLUMN id SET DEFAULT nextval('public.vaccinations_id_seq'::regclass);


--
-- Name: vaccines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccines ALTER COLUMN id SET DEFAULT nextval('public.vaccines_id_seq'::regclass);


--
-- Name: vital_signs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs ALTER COLUMN id SET DEFAULT nextval('public.vital_signs_id_seq'::regclass);


--
-- Name: waitlist id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist ALTER COLUMN id SET DEFAULT nextval('public.waitlist_id_seq'::regclass);


--
-- Name: warehouses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouses ALTER COLUMN id SET DEFAULT nextval('public.warehouses_id_seq'::regclass);


--
-- Name: withdrawal_confirmations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations ALTER COLUMN id SET DEFAULT nextval('public.withdrawal_confirmations_id_seq'::regclass);


--
-- Name: withdrawal_rule_catalogues id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_rule_catalogues ALTER COLUMN id SET DEFAULT nextval('public.withdrawal_rule_catalogues_id_seq'::regclass);


--
-- Name: absences absences_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_pkey PRIMARY KEY (id);


--
-- Name: ai_usage_daily ai_usage_daily_organization_id_day_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ai_usage_daily
    ADD CONSTRAINT ai_usage_daily_organization_id_day_unique UNIQUE (organization_id, day);


--
-- Name: ai_usage_daily ai_usage_daily_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ai_usage_daily
    ADD CONSTRAINT ai_usage_daily_pkey PRIMARY KEY (id);


--
-- Name: anesthesia_records anesthesia_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_pkey PRIMARY KEY (id);


--
-- Name: animal_allergies animal_allergies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_allergies
    ADD CONSTRAINT animal_allergies_pkey PRIMARY KEY (id);


--
-- Name: animal_identities animal_identities_identity_type_identity_value_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_identities
    ADD CONSTRAINT animal_identities_identity_type_identity_value_unique UNIQUE (identity_type, identity_value);


--
-- Name: animal_identities animal_identities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_identities
    ADD CONSTRAINT animal_identities_pkey PRIMARY KEY (id);


--
-- Name: animal_locales animal_locales_animal_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_locales
    ADD CONSTRAINT animal_locales_animal_id_locale_unique UNIQUE (animal_id, locale);


--
-- Name: animal_locales animal_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_locales
    ADD CONSTRAINT animal_locales_pkey PRIMARY KEY (id);


--
-- Name: animal_owner_profiles animal_owner_profiles_animal_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles
    ADD CONSTRAINT animal_owner_profiles_animal_id_unique UNIQUE (animal_id);


--
-- Name: animal_owner_profiles animal_owner_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles
    ADD CONSTRAINT animal_owner_profiles_pkey PRIMARY KEY (id);


--
-- Name: animal_public_profiles animal_public_profiles_animal_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_animal_id_unique UNIQUE (animal_id);


--
-- Name: animal_public_profiles animal_public_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_pkey PRIMARY KEY (id);


--
-- Name: animal_public_profiles animal_public_profiles_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_token_hash_unique UNIQUE (token_hash);


--
-- Name: animal_weights animal_weights_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_weights
    ADD CONSTRAINT animal_weights_pkey PRIMARY KEY (id);


--
-- Name: animals animals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals
    ADD CONSTRAINT animals_pkey PRIMARY KEY (id);


--
-- Name: api_keys api_keys_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_pkey PRIMARY KEY (id);


--
-- Name: appointment_deposits appointment_deposits_appointment_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_appointment_id_unique UNIQUE (appointment_id);


--
-- Name: appointment_deposits appointment_deposits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_pkey PRIMARY KEY (id);


--
-- Name: appointment_resources appointment_resources_no_overlap; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_resources
    ADD CONSTRAINT appointment_resources_no_overlap EXCLUDE USING gist (organization_id WITH =, resource_type WITH =, resource_id WITH =, tstzrange(starts_at, ends_at, '[)'::text) WITH &&) WHERE (is_active);


--
-- Name: appointment_resources appointment_resources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_resources
    ADD CONSTRAINT appointment_resources_pkey PRIMARY KEY (id);


--
-- Name: appointments appointments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_pkey PRIMARY KEY (id);


--
-- Name: audit_logs audit_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id, occurred_at);


--
-- Name: audit_logs_default audit_logs_default_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs_default
    ADD CONSTRAINT audit_logs_default_pkey PRIMARY KEY (id, occurred_at);


--
-- Name: breeds breeds_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.breeds
    ADD CONSTRAINT breeds_pkey PRIMARY KEY (id);


--
-- Name: breeds breeds_species_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.breeds
    ADD CONSTRAINT breeds_species_id_code_unique UNIQUE (species_id, code);


--
-- Name: channel_webhook_events channel_webhook_events_channel_event_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.channel_webhook_events
    ADD CONSTRAINT channel_webhook_events_channel_event_id_unique UNIQUE (channel, event_id);


--
-- Name: channel_webhook_events channel_webhook_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.channel_webhook_events
    ADD CONSTRAINT channel_webhook_events_pkey PRIMARY KEY (id);


--
-- Name: clinical_records clinical_records_encounter_id_record_type_version_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_encounter_id_record_type_version_unique UNIQUE (encounter_id, record_type, version);


--
-- Name: clinical_records clinical_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_pkey PRIMARY KEY (id);


--
-- Name: consent_audit_log consent_audit_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consent_audit_log
    ADD CONSTRAINT consent_audit_log_pkey PRIMARY KEY (id);


--
-- Name: consents consents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents
    ADD CONSTRAINT consents_pkey PRIMARY KEY (id);


--
-- Name: countries countries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.countries
    ADD CONSTRAINT countries_pkey PRIMARY KEY (code);


--
-- Name: data_sharing_requests data_sharing_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_pkey PRIMARY KEY (id);


--
-- Name: deworming deworming_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_pkey PRIMARY KEY (id);


--
-- Name: directory_claim_requests directory_claim_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_claim_requests
    ADD CONSTRAINT directory_claim_requests_pkey PRIMARY KEY (id);


--
-- Name: directory_correction_requests directory_correction_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_correction_requests
    ADD CONSTRAINT directory_correction_requests_pkey PRIMARY KEY (id);


--
-- Name: directory_listing_locales directory_listing_locales_directory_listing_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listing_locales
    ADD CONSTRAINT directory_listing_locales_directory_listing_id_locale_unique UNIQUE (directory_listing_id, locale);


--
-- Name: directory_listing_locales directory_listing_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listing_locales
    ADD CONSTRAINT directory_listing_locales_pkey PRIMARY KEY (id);


--
-- Name: directory_listings directory_listings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listings
    ADD CONSTRAINT directory_listings_pkey PRIMARY KEY (id);


--
-- Name: directory_listings directory_listings_slug_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listings
    ADD CONSTRAINT directory_listings_slug_unique UNIQUE (slug);


--
-- Name: directory_profiles directory_profiles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_profiles
    ADD CONSTRAINT directory_profiles_pkey PRIMARY KEY (id);


--
-- Name: directory_profiles directory_profiles_slug_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_profiles
    ADD CONSTRAINT directory_profiles_slug_unique UNIQUE (slug);


--
-- Name: document_shares document_shares_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_shares
    ADD CONSTRAINT document_shares_pkey PRIMARY KEY (id);


--
-- Name: document_shares document_shares_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_shares
    ADD CONSTRAINT document_shares_token_unique UNIQUE (token);


--
-- Name: documents documents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_pkey PRIMARY KEY (id);


--
-- Name: emergency_cases emergency_cases_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_pkey PRIMARY KEY (id);


--
-- Name: emergency_cases emergency_cases_public_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_public_token_hash_unique UNIQUE (public_token_hash);


--
-- Name: emergency_duty_shifts emergency_duty_shifts_organization_id_date_duty_type_practition; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_duty_shifts
    ADD CONSTRAINT emergency_duty_shifts_organization_id_date_duty_type_practition UNIQUE (organization_id, date, duty_type, practitioner_id);


--
-- Name: emergency_duty_shifts emergency_duty_shifts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_duty_shifts
    ADD CONSTRAINT emergency_duty_shifts_pkey PRIMARY KEY (id);


--
-- Name: emergency_routing_log emergency_routing_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_routing_log
    ADD CONSTRAINT emergency_routing_log_pkey PRIMARY KEY (id);


--
-- Name: encounters encounters_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_pkey PRIMARY KEY (id);


--
-- Name: farm_herds farm_herds_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farm_herds
    ADD CONSTRAINT farm_herds_pkey PRIMARY KEY (id);


--
-- Name: farms farms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farms
    ADD CONSTRAINT farms_pkey PRIMARY KEY (id);


--
-- Name: fiscal_item_codes fiscal_item_codes_code_number_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_item_codes
    ADD CONSTRAINT fiscal_item_codes_code_number_key UNIQUE (code_number);


--
-- Name: fiscal_item_codes fiscal_item_codes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_item_codes
    ADD CONSTRAINT fiscal_item_codes_pkey PRIMARY KEY (id);


--
-- Name: fiscal_outbox fiscal_outbox_idempotency_key_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox
    ADD CONSTRAINT fiscal_outbox_idempotency_key_key UNIQUE (idempotency_key);


--
-- Name: fiscal_outbox fiscal_outbox_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox
    ADD CONSTRAINT fiscal_outbox_pkey PRIMARY KEY (id);


--
-- Name: fiscal_outbox fiscal_outbox_request_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox
    ADD CONSTRAINT fiscal_outbox_request_id_key UNIQUE (request_id);


--
-- Name: fiscal_receipts fiscal_receipts_outbox_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts
    ADD CONSTRAINT fiscal_receipts_outbox_id_key UNIQUE (outbox_id);


--
-- Name: fiscal_receipts fiscal_receipts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts
    ADD CONSTRAINT fiscal_receipts_pkey PRIMARY KEY (id);


--
-- Name: fiscal_settings fiscal_settings_organization_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_settings
    ADD CONSTRAINT fiscal_settings_organization_id_key UNIQUE (organization_id);


--
-- Name: fiscal_settings fiscal_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_settings
    ADD CONSTRAINT fiscal_settings_pkey PRIMARY KEY (id);


--
-- Name: fiscalization_log fiscalization_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscalization_log
    ADD CONSTRAINT fiscalization_log_pkey PRIMARY KEY (id);


--
-- Name: geo_cities geo_cities_geonames_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_cities
    ADD CONSTRAINT geo_cities_geonames_id_unique UNIQUE (geonames_id);


--
-- Name: geo_cities geo_cities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_cities
    ADD CONSTRAINT geo_cities_pkey PRIMARY KEY (id);


--
-- Name: geo_countries geo_countries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_countries
    ADD CONSTRAINT geo_countries_pkey PRIMARY KEY (code);


--
-- Name: geo_regions geo_regions_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_regions
    ADD CONSTRAINT geo_regions_code_unique UNIQUE (code);


--
-- Name: geo_regions geo_regions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.geo_regions
    ADD CONSTRAINT geo_regions_pkey PRIMARY KEY (id);


--
-- Name: herd_animals herd_animals_organization_id_ear_tag_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_organization_id_ear_tag_unique UNIQUE (organization_id, ear_tag);


--
-- Name: herd_animals herd_animals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_pkey PRIMARY KEY (id);


--
-- Name: herd_health_events herd_health_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_pkey PRIMARY KEY (id);


--
-- Name: hospitalization_records hospitalization_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_pkey PRIMARY KEY (id);


--
-- Name: inventory_batches inventory_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_batches
    ADD CONSTRAINT inventory_batches_pkey PRIMARY KEY (id);


--
-- Name: inventory_items inventory_items_organization_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_organization_id_code_unique UNIQUE (organization_id, code);


--
-- Name: inventory_items inventory_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_pkey PRIMARY KEY (id);


--
-- Name: inventory_movements inventory_movements_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_pkey PRIMARY KEY (id);


--
-- Name: inventory_suppliers inventory_suppliers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_suppliers
    ADD CONSTRAINT inventory_suppliers_pkey PRIMARY KEY (id);


--
-- Name: invoices invoices_fiscal_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_fiscal_number_unique UNIQUE (fiscal_number);


--
-- Name: invoices invoices_invoice_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_invoice_number_unique UNIQUE (invoice_number);


--
-- Name: invoices invoices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_pkey PRIMARY KEY (id);


--
-- Name: lab_results lab_results_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results
    ADD CONSTRAINT lab_results_pkey PRIMARY KEY (id);


--
-- Name: lab_samples lab_samples_organization_id_sample_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_organization_id_sample_code_unique UNIQUE (organization_id, sample_code);


--
-- Name: lab_samples lab_samples_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_pkey PRIMARY KEY (id);


--
-- Name: lost_pet_reports lost_pet_reports_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports
    ADD CONSTRAINT lost_pet_reports_pkey PRIMARY KEY (id);


--
-- Name: lost_pet_reports lost_pet_reports_public_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports
    ADD CONSTRAINT lost_pet_reports_public_id_unique UNIQUE (public_id);


--
-- Name: mail_rotation_stats mail_rotation_stats_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mail_rotation_stats
    ADD CONSTRAINT mail_rotation_stats_pkey PRIMARY KEY (id);


--
-- Name: mail_rotation_stats mail_rotation_stats_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mail_rotation_stats
    ADD CONSTRAINT mail_rotation_stats_unique UNIQUE (provider, bucket_hour, priority, outcome);


--
-- Name: marketing_consents marketing_consents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents
    ADD CONSTRAINT marketing_consents_pkey PRIMARY KEY (id);


--
-- Name: marketplace_item_locales marketplace_item_locales_marketplace_item_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_item_locales
    ADD CONSTRAINT marketplace_item_locales_marketplace_item_id_locale_unique UNIQUE (marketplace_item_id, locale);


--
-- Name: marketplace_item_locales marketplace_item_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_item_locales
    ADD CONSTRAINT marketplace_item_locales_pkey PRIMARY KEY (id);


--
-- Name: marketplace_items marketplace_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_items
    ADD CONSTRAINT marketplace_items_pkey PRIMARY KEY (id);


--
-- Name: medications medications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_pkey PRIMARY KEY (id);


--
-- Name: memberships memberships_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.memberships
    ADD CONSTRAINT memberships_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: notification_templates notification_templates_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notification_templates
    ADD CONSTRAINT notification_templates_key_unique UNIQUE (key);


--
-- Name: notification_templates notification_templates_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notification_templates
    ADD CONSTRAINT notification_templates_pkey PRIMARY KEY (id);


--
-- Name: notifications notifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);


--
-- Name: organization_channel_settings organization_channel_settings_organization_id_channel_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_channel_settings
    ADD CONSTRAINT organization_channel_settings_organization_id_channel_unique UNIQUE (organization_id, channel);


--
-- Name: organization_channel_settings organization_channel_settings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_channel_settings
    ADD CONSTRAINT organization_channel_settings_pkey PRIMARY KEY (id);


--
-- Name: organization_locales organization_locales_organization_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_locales
    ADD CONSTRAINT organization_locales_organization_id_locale_unique UNIQUE (organization_id, locale);


--
-- Name: organization_locales organization_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_locales
    ADD CONSTRAINT organization_locales_pkey PRIMARY KEY (id);


--
-- Name: organizations organizations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_pkey PRIMARY KEY (id);


--
-- Name: organizations organizations_slug_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_slug_unique UNIQUE (slug);


--
-- Name: outbox_events outbox_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.outbox_events
    ADD CONSTRAINT outbox_events_pkey PRIMARY KEY (id);


--
-- Name: owner_account_requests owner_account_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_account_requests
    ADD CONSTRAINT owner_account_requests_pkey PRIMARY KEY (id);


--
-- Name: owner_account_requests owner_account_requests_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_account_requests
    ADD CONSTRAINT owner_account_requests_token_hash_unique UNIQUE (token_hash);


--
-- Name: owner_animal owner_animal_owner_id_animal_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_animal
    ADD CONSTRAINT owner_animal_owner_id_animal_id_unique UNIQUE (owner_id, animal_id);


--
-- Name: owner_animal owner_animal_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_animal
    ADD CONSTRAINT owner_animal_pkey PRIMARY KEY (id);


--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens
    ADD CONSTRAINT owner_channel_link_tokens_pkey PRIMARY KEY (id);


--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens
    ADD CONSTRAINT owner_channel_link_tokens_token_hash_unique UNIQUE (token_hash);


--
-- Name: owner_channel_links owner_channel_links_owner_id_channel_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_links
    ADD CONSTRAINT owner_channel_links_owner_id_channel_unique UNIQUE (owner_id, channel);


--
-- Name: owner_channel_links owner_channel_links_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_links
    ADD CONSTRAINT owner_channel_links_pkey PRIMARY KEY (id);


--
-- Name: owner_devices owner_devices_owner_id_token_hash_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_devices
    ADD CONSTRAINT owner_devices_owner_id_token_hash_unique UNIQUE (owner_id, token_hash);


--
-- Name: owner_devices owner_devices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_devices
    ADD CONSTRAINT owner_devices_pkey PRIMARY KEY (id);


--
-- Name: owner_favorites owner_favorites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites
    ADD CONSTRAINT owner_favorites_pkey PRIMARY KEY (id);


--
-- Name: owner_locales owner_locales_owner_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_locales
    ADD CONSTRAINT owner_locales_owner_id_locale_unique UNIQUE (owner_id, locale);


--
-- Name: owner_locales owner_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_locales
    ADD CONSTRAINT owner_locales_pkey PRIMARY KEY (id);


--
-- Name: owner_package_redemptions owner_package_redemptions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions
    ADD CONSTRAINT owner_package_redemptions_pkey PRIMARY KEY (id);


--
-- Name: owner_packages owner_packages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_pkey PRIMARY KEY (id);


--
-- Name: owners owners_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners
    ADD CONSTRAINT owners_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: payment_webhook_events payment_webhook_events_driver_event_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_webhook_events
    ADD CONSTRAINT payment_webhook_events_driver_event_id_key UNIQUE (driver, event_id);


--
-- Name: payment_webhook_events payment_webhook_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_webhook_events
    ADD CONSTRAINT payment_webhook_events_pkey PRIMARY KEY (id);


--
-- Name: payments payments_payment_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_payment_number_unique UNIQUE (payment_number);


--
-- Name: payments payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);


--
-- Name: practitioner_locales practitioner_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioner_locales
    ADD CONSTRAINT practitioner_locales_pkey PRIMARY KEY (id);


--
-- Name: practitioner_locales practitioner_locales_practitioner_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioner_locales
    ADD CONSTRAINT practitioner_locales_practitioner_id_locale_unique UNIQUE (practitioner_id, locale);


--
-- Name: practitioners practitioners_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioners
    ADD CONSTRAINT practitioners_pkey PRIMARY KEY (id);


--
-- Name: promo_banners promo_banners_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_banners
    ADD CONSTRAINT promo_banners_pkey PRIMARY KEY (id);


--
-- Name: recurrence_rules recurrence_rules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurrence_rules
    ADD CONSTRAINT recurrence_rules_pkey PRIMARY KEY (id);


--
-- Name: reproductive_events reproductive_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events
    ADD CONSTRAINT reproductive_events_pkey PRIMARY KEY (id);


--
-- Name: review_helpful_votes review_helpful_votes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review_helpful_votes
    ADD CONSTRAINT review_helpful_votes_pkey PRIMARY KEY (id);


--
-- Name: review_helpful_votes review_helpful_votes_review_id_owner_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review_helpful_votes
    ADD CONSTRAINT review_helpful_votes_review_id_owner_id_unique UNIQUE (review_id, owner_id);


--
-- Name: reviews reviews_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_pkey PRIMARY KEY (id);


--
-- Name: roles roles_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_key_unique UNIQUE (key);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: room_locales room_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.room_locales
    ADD CONSTRAINT room_locales_pkey PRIMARY KEY (id);


--
-- Name: room_locales room_locales_room_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.room_locales
    ADD CONSTRAINT room_locales_room_id_locale_unique UNIQUE (room_id, locale);


--
-- Name: rooms rooms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_pkey PRIMARY KEY (id);


--
-- Name: schedules schedules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_pkey PRIMARY KEY (id);


--
-- Name: service_locales service_locales_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_locales
    ADD CONSTRAINT service_locales_pkey PRIMARY KEY (id);


--
-- Name: service_locales service_locales_service_id_locale_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_locales
    ADD CONSTRAINT service_locales_service_id_locale_unique UNIQUE (service_id, locale);


--
-- Name: service_packages service_packages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_packages
    ADD CONSTRAINT service_packages_pkey PRIMARY KEY (id);


--
-- Name: service_pricing service_pricing_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_pricing
    ADD CONSTRAINT service_pricing_pkey PRIMARY KEY (id);


--
-- Name: service_pricing service_pricing_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_pricing
    ADD CONSTRAINT service_pricing_unique UNIQUE (service_id, organization_id, effective_from);


--
-- Name: service_resources service_resources_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_resources
    ADD CONSTRAINT service_resources_pkey PRIMARY KEY (id);


--
-- Name: services services_organization_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_organization_id_code_unique UNIQUE (organization_id, code);


--
-- Name: services services_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_pkey PRIMARY KEY (id);


--
-- Name: species species_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.species
    ADD CONSTRAINT species_code_unique UNIQUE (code);


--
-- Name: species species_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.species
    ADD CONSTRAINT species_pkey PRIMARY KEY (id);


--
-- Name: stock_transfers stock_transfers_id_organization_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_id_organization_id_unique UNIQUE (id, organization_id);


--
-- Name: stock_transfers stock_transfers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_pkey PRIMARY KEY (id);


--
-- Name: stock_transfers stock_transfers_reference_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_reference_unique UNIQUE (reference);


--
-- Name: subscription_payments subscription_payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments
    ADD CONSTRAINT subscription_payments_pkey PRIMARY KEY (id);


--
-- Name: subscription_payments subscription_payments_reference_number_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments
    ADD CONSTRAINT subscription_payments_reference_number_key UNIQUE (reference_number);


--
-- Name: surgery_records surgery_records_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_pkey PRIMARY KEY (id);


--
-- Name: user_organizations user_organizations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_organizations
    ADD CONSTRAINT user_organizations_pkey PRIMARY KEY (id);


--
-- Name: user_organizations user_organizations_user_id_organization_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_organizations
    ADD CONSTRAINT user_organizations_user_id_organization_id_unique UNIQUE (user_id, organization_id);


--
-- Name: user_roles user_roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles
    ADD CONSTRAINT user_roles_pkey PRIMARY KEY (id);


--
-- Name: user_roles user_roles_user_id_organization_id_role_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles
    ADD CONSTRAINT user_roles_user_id_organization_id_role_id_unique UNIQUE (user_id, organization_id, role_id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: vaccination_certificates vaccination_certificates_certificate_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_certificate_number_unique UNIQUE (certificate_number);


--
-- Name: vaccination_certificates vaccination_certificates_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_pkey PRIMARY KEY (id);


--
-- Name: vaccination_reminders vaccination_reminders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders
    ADD CONSTRAINT vaccination_reminders_pkey PRIMARY KEY (id);


--
-- Name: vaccinations vaccinations_certificate_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_certificate_number_unique UNIQUE (certificate_number);


--
-- Name: vaccinations vaccinations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_pkey PRIMARY KEY (id);


--
-- Name: vaccines vaccines_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccines
    ADD CONSTRAINT vaccines_code_unique UNIQUE (code);


--
-- Name: vaccines vaccines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccines
    ADD CONSTRAINT vaccines_pkey PRIMARY KEY (id);


--
-- Name: vital_signs vital_signs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs
    ADD CONSTRAINT vital_signs_pkey PRIMARY KEY (id);


--
-- Name: waitlist waitlist_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_pkey PRIMARY KEY (id);


--
-- Name: warehouses warehouses_id_organization_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouses
    ADD CONSTRAINT warehouses_id_organization_id_unique UNIQUE (id, organization_id);


--
-- Name: warehouses warehouses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouses
    ADD CONSTRAINT warehouses_pkey PRIMARY KEY (id);


--
-- Name: withdrawal_confirmations withdrawal_confirmations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_pkey PRIMARY KEY (id);


--
-- Name: withdrawal_rule_catalogues withdrawal_rule_catalogues_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_rule_catalogues
    ADD CONSTRAINT withdrawal_rule_catalogues_pkey PRIMARY KEY (id);


--
-- Name: withdrawal_rule_catalogues withdrawal_rule_catalogues_version_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_rule_catalogues
    ADD CONSTRAINT withdrawal_rule_catalogues_version_unique UNIQUE (version);


--
-- Name: absences_organization_id_start_date_end_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX absences_organization_id_start_date_end_date_index ON public.absences USING btree (organization_id, start_date, end_date);


--
-- Name: absences_practitioner_id_start_date_end_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX absences_practitioner_id_start_date_end_date_index ON public.absences USING btree (practitioner_id, start_date, end_date);


--
-- Name: absences_room_id_start_date_end_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX absences_room_id_start_date_end_date_index ON public.absences USING btree (room_id, start_date, end_date);


--
-- Name: anesthesia_records_anesthetist_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX anesthesia_records_anesthetist_id_started_at_index ON public.anesthesia_records USING btree (anesthetist_id, started_at);


--
-- Name: anesthesia_records_organization_id_animal_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX anesthesia_records_organization_id_animal_id_started_at_index ON public.anesthesia_records USING btree (organization_id, animal_id, started_at);


--
-- Name: animal_allergies_organization_id_animal_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animal_allergies_organization_id_animal_id_index ON public.animal_allergies USING btree (organization_id, animal_id);


--
-- Name: animal_identities_animal_id_identity_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animal_identities_animal_id_identity_type_index ON public.animal_identities USING btree (animal_id, identity_type);


--
-- Name: animal_owner_profiles_organization_id_owner_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animal_owner_profiles_organization_id_owner_id_index ON public.animal_owner_profiles USING btree (organization_id, owner_id);


--
-- Name: animal_public_profiles_organization_id_owner_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animal_public_profiles_organization_id_owner_id_index ON public.animal_public_profiles USING btree (organization_id, owner_id);


--
-- Name: animal_weights_organization_id_animal_id_measured_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animal_weights_organization_id_animal_id_measured_at_index ON public.animal_weights USING btree (organization_id, animal_id, measured_at);


--
-- Name: animals_microchip_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animals_microchip_index ON public.animals USING btree (microchip);


--
-- Name: animals_organization_id_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animals_organization_id_owner_id_status_index ON public.animals USING btree (organization_id, owner_id, status);


--
-- Name: animals_organization_id_species_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animals_organization_id_species_id_status_index ON public.animals USING btree (organization_id, species_id, status);


--
-- Name: animals_passport_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX animals_passport_number_index ON public.animals USING btree (passport_number);


--
-- Name: api_keys_organization_id_revoked_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX api_keys_organization_id_revoked_at_index ON public.api_keys USING btree (organization_id, revoked_at);


--
-- Name: appointment_deposits_organization_id_status_due_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointment_deposits_organization_id_status_due_at_index ON public.appointment_deposits USING btree (organization_id, status, due_at);


--
-- Name: appointment_deposits_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointment_deposits_owner_id_status_index ON public.appointment_deposits USING btree (owner_id, status);


--
-- Name: appointment_resources_appointment_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointment_resources_appointment_id_index ON public.appointment_resources USING btree (appointment_id);


--
-- Name: appointment_resources_organization_id_resource_type_resource_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointment_resources_organization_id_resource_type_resource_id ON public.appointment_resources USING btree (organization_id, resource_type, resource_id, starts_at);


--
-- Name: appointments_animal_id_starts_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_animal_id_starts_at_index ON public.appointments USING btree (animal_id, starts_at);


--
-- Name: appointments_organization_id_practitioner_id_starts_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_organization_id_practitioner_id_starts_at_index ON public.appointments USING btree (organization_id, practitioner_id, starts_at);


--
-- Name: appointments_organization_id_room_id_starts_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_organization_id_room_id_starts_at_index ON public.appointments USING btree (organization_id, room_id, starts_at);


--
-- Name: appointments_organization_id_starts_at_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_organization_id_starts_at_status_index ON public.appointments USING btree (organization_id, starts_at, status);


--
-- Name: appointments_owner_id_starts_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_owner_id_starts_at_index ON public.appointments USING btree (owner_id, starts_at);


--
-- Name: appointments_status_starts_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX appointments_status_starts_at_index ON public.appointments USING btree (status, starts_at);


--
-- Name: audit_logs_correlation_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_correlation_id_index ON ONLY public.audit_logs USING btree (correlation_id);


--
-- Name: audit_logs_default_correlation_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_default_correlation_id_idx ON public.audit_logs_default USING btree (correlation_id);


--
-- Name: audit_logs_entity_type_entity_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_entity_type_entity_id_occurred_at_index ON ONLY public.audit_logs USING btree (entity_type, entity_id, occurred_at);


--
-- Name: audit_logs_default_entity_type_entity_id_occurred_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_default_entity_type_entity_id_occurred_at_idx ON public.audit_logs_default USING btree (entity_type, entity_id, occurred_at);


--
-- Name: audit_logs_event_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_event_type_index ON ONLY public.audit_logs USING btree (event_type);


--
-- Name: audit_logs_default_event_type_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_default_event_type_idx ON public.audit_logs_default USING btree (event_type);


--
-- Name: audit_logs_organization_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_organization_id_occurred_at_index ON ONLY public.audit_logs USING btree (organization_id, occurred_at);


--
-- Name: audit_logs_default_organization_id_occurred_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_default_organization_id_occurred_at_idx ON public.audit_logs_default USING btree (organization_id, occurred_at);


--
-- Name: audit_logs_user_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_user_id_occurred_at_index ON ONLY public.audit_logs USING btree (user_id, occurred_at);


--
-- Name: audit_logs_default_user_id_occurred_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_logs_default_user_id_occurred_at_idx ON public.audit_logs_default USING btree (user_id, occurred_at);


--
-- Name: breeds_species_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX breeds_species_id_is_active_index ON public.breeds USING btree (species_id, is_active);


--
-- Name: clinical_records_author_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX clinical_records_author_id_status_index ON public.clinical_records USING btree (author_id, status);


--
-- Name: clinical_records_encounter_id_record_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX clinical_records_encounter_id_record_type_index ON public.clinical_records USING btree (encounter_id, record_type);


--
-- Name: clinical_records_organization_id_animal_id_record_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX clinical_records_organization_id_animal_id_record_type_index ON public.clinical_records USING btree (organization_id, animal_id, record_type);


--
-- Name: clinical_records_status_signed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX clinical_records_status_signed_at_index ON public.clinical_records USING btree (status, signed_at);


--
-- Name: consent_audit_log_changed_by_changed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX consent_audit_log_changed_by_changed_at_index ON public.consent_audit_log USING btree (changed_by, changed_at);


--
-- Name: consent_audit_log_consent_id_changed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX consent_audit_log_consent_id_changed_at_index ON public.consent_audit_log USING btree (consent_id, changed_at);


--
-- Name: consents_animal_id_purpose_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX consents_animal_id_purpose_status_index ON public.consents USING btree (animal_id, purpose, status);


--
-- Name: consents_organization_id_owner_id_purpose_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX consents_organization_id_owner_id_purpose_status_index ON public.consents USING btree (organization_id, owner_id, purpose, status);


--
-- Name: consents_status_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX consents_status_expires_at_index ON public.consents USING btree (status, expires_at);


--
-- Name: data_sharing_requests_organization_id_status_requested_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX data_sharing_requests_organization_id_status_requested_at_index ON public.data_sharing_requests USING btree (organization_id, status, requested_at);


--
-- Name: data_sharing_requests_owner_id_animal_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX data_sharing_requests_owner_id_animal_id_status_index ON public.data_sharing_requests USING btree (owner_id, animal_id, status);


--
-- Name: data_sharing_requests_target_organization_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX data_sharing_requests_target_organization_id_status_index ON public.data_sharing_requests USING btree (target_organization_id, status);


--
-- Name: deworming_next_due_at_organization_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX deworming_next_due_at_organization_id_index ON public.deworming USING btree (next_due_at, organization_id);


--
-- Name: deworming_organization_id_animal_id_administered_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX deworming_organization_id_animal_id_administered_at_index ON public.deworming USING btree (organization_id, animal_id, administered_at);


--
-- Name: directory_claim_requests_directory_profile_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_claim_requests_directory_profile_id_index ON public.directory_claim_requests USING btree (directory_profile_id);


--
-- Name: directory_claim_requests_status_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_claim_requests_status_created_at_index ON public.directory_claim_requests USING btree (status, created_at);


--
-- Name: directory_correction_requests_directory_profile_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_correction_requests_directory_profile_id_index ON public.directory_correction_requests USING btree (directory_profile_id);


--
-- Name: directory_correction_requests_status_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_correction_requests_status_created_at_index ON public.directory_correction_requests USING btree (status, created_at);


--
-- Name: directory_listings_services_offered_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_listings_services_offered_gin_index ON public.directory_listings USING gin (services_offered jsonb_path_ops);


--
-- Name: directory_listings_slug_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_listings_slug_index ON public.directory_listings USING btree (slug);


--
-- Name: directory_listings_specialties_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_listings_specialties_gin_index ON public.directory_listings USING gin (specialties jsonb_path_ops);


--
-- Name: directory_listings_species_treated_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_listings_species_treated_gin_index ON public.directory_listings USING gin (species_treated jsonb_path_ops);


--
-- Name: directory_listings_status_featured_until_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_listings_status_featured_until_index ON public.directory_listings USING btree (status, featured_until);


--
-- Name: directory_profiles_status_city_slug_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_profiles_status_city_slug_index ON public.directory_profiles USING btree (status, city_slug);


--
-- Name: directory_profiles_status_kind_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX directory_profiles_status_kind_index ON public.directory_profiles USING btree (status, kind);


--
-- Name: document_shares_document_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX document_shares_document_id_is_active_index ON public.document_shares USING btree (document_id, is_active);


--
-- Name: document_shares_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX document_shares_expires_at_index ON public.document_shares USING btree (expires_at);


--
-- Name: document_shares_token_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX document_shares_token_is_active_index ON public.document_shares USING btree (token, is_active);


--
-- Name: documents_animal_id_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documents_animal_id_type_index ON public.documents USING btree (animal_id, type);


--
-- Name: documents_checksum_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documents_checksum_index ON public.documents USING btree (checksum);


--
-- Name: documents_encounter_id_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documents_encounter_id_type_index ON public.documents USING btree (encounter_id, type);


--
-- Name: documents_organization_id_type_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documents_organization_id_type_status_index ON public.documents USING btree (organization_id, type, status);


--
-- Name: documents_owner_id_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX documents_owner_id_type_index ON public.documents USING btree (owner_id, type);


--
-- Name: emergency_cases_animal_id_received_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_cases_animal_id_received_at_index ON public.emergency_cases USING btree (animal_id, received_at);


--
-- Name: emergency_cases_organization_id_status_received_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_cases_organization_id_status_received_at_index ON public.emergency_cases USING btree (organization_id, status, received_at);


--
-- Name: emergency_cases_routed_to_organization_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_cases_routed_to_organization_id_status_index ON public.emergency_cases USING btree (routed_to_organization_id, status);


--
-- Name: emergency_duty_shifts_organization_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_duty_shifts_organization_id_date_index ON public.emergency_duty_shifts USING btree (organization_id, date);


--
-- Name: emergency_duty_shifts_practitioner_id_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_duty_shifts_practitioner_id_date_index ON public.emergency_duty_shifts USING btree (practitioner_id, date);


--
-- Name: emergency_routing_log_emergency_case_id_contacted_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_routing_log_emergency_case_id_contacted_at_index ON public.emergency_routing_log USING btree (emergency_case_id, contacted_at);


--
-- Name: emergency_routing_log_organization_id_contacted_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX emergency_routing_log_organization_id_contacted_at_index ON public.emergency_routing_log USING btree (organization_id, contacted_at);


--
-- Name: encounters_organization_id_animal_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX encounters_organization_id_animal_id_started_at_index ON public.encounters USING btree (organization_id, animal_id, started_at);


--
-- Name: encounters_organization_id_practitioner_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX encounters_organization_id_practitioner_id_started_at_index ON public.encounters USING btree (organization_id, practitioner_id, started_at);


--
-- Name: encounters_organization_id_status_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX encounters_organization_id_status_started_at_index ON public.encounters USING btree (organization_id, status, started_at);


--
-- Name: encounters_organization_id_type_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX encounters_organization_id_type_status_index ON public.encounters USING btree (organization_id, type, status);


--
-- Name: farm_herds_organization_id_farm_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX farm_herds_organization_id_farm_id_index ON public.farm_herds USING btree (organization_id, farm_id);


--
-- Name: farms_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX farms_organization_id_is_active_index ON public.farms USING btree (organization_id, is_active);


--
-- Name: fiscal_item_codes_generic_uidx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX fiscal_item_codes_generic_uidx ON public.fiscal_item_codes USING btree (organization_id) WHERE (price_item_id IS NULL);


--
-- Name: fiscal_item_codes_item_uidx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX fiscal_item_codes_item_uidx ON public.fiscal_item_codes USING btree (organization_id, price_item_id) WHERE (price_item_id IS NOT NULL);


--
-- Name: fiscal_outbox_due_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscal_outbox_due_idx ON public.fiscal_outbox USING btree (status, next_attempt_at);


--
-- Name: fiscal_outbox_invoice_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscal_outbox_invoice_idx ON public.fiscal_outbox USING btree (invoice_id);


--
-- Name: fiscal_outbox_org_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscal_outbox_org_idx ON public.fiscal_outbox USING btree (organization_id, status);


--
-- Name: fiscal_receipts_invoice_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscal_receipts_invoice_idx ON public.fiscal_receipts USING btree (invoice_id);


--
-- Name: fiscal_receipts_number_uidx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX fiscal_receipts_number_uidx ON public.fiscal_receipts USING btree (organization_id, fiscal_number);


--
-- Name: fiscalization_log_invoice_id_requested_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscalization_log_invoice_id_requested_at_index ON public.fiscalization_log USING btree (invoice_id, requested_at);


--
-- Name: fiscalization_log_jurisdiction_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscalization_log_jurisdiction_status_index ON public.fiscalization_log USING btree (jurisdiction, status);


--
-- Name: fiscalization_log_organization_id_requested_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX fiscalization_log_organization_id_requested_at_index ON public.fiscalization_log USING btree (organization_id, requested_at);


--
-- Name: geo_cities_country_code_area_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_cities_country_code_area_code_index ON public.geo_cities USING btree (country_code, area_code);


--
-- Name: geo_cities_country_code_population_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_cities_country_code_population_index ON public.geo_cities USING btree (country_code, population);


--
-- Name: geo_cities_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_cities_name_index ON public.geo_cities USING btree (name);


--
-- Name: geo_cities_region_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_cities_region_id_index ON public.geo_cities USING btree (region_id);


--
-- Name: geo_regions_country_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_regions_country_code_index ON public.geo_regions USING btree (country_code);


--
-- Name: geo_regions_country_code_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_regions_country_code_type_index ON public.geo_regions USING btree (country_code, type);


--
-- Name: geo_regions_parent_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX geo_regions_parent_id_index ON public.geo_regions USING btree (parent_id);


--
-- Name: herd_animals_organization_id_farm_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX herd_animals_organization_id_farm_id_status_index ON public.herd_animals USING btree (organization_id, farm_id, status);


--
-- Name: herd_health_events_organization_id_farm_id_performed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX herd_health_events_organization_id_farm_id_performed_at_index ON public.herd_health_events USING btree (organization_id, farm_id, performed_at);


--
-- Name: herd_health_events_organization_id_next_due_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX herd_health_events_organization_id_next_due_at_index ON public.herd_health_events USING btree (organization_id, next_due_at);


--
-- Name: hospitalization_records_attending_vet_id_admitted_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX hospitalization_records_attending_vet_id_admitted_at_index ON public.hospitalization_records USING btree (attending_vet_id, admitted_at);


--
-- Name: hospitalization_records_cage_id_admitted_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX hospitalization_records_cage_id_admitted_at_index ON public.hospitalization_records USING btree (cage_id, admitted_at);


--
-- Name: hospitalization_records_organization_id_animal_id_admitted_at_i; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX hospitalization_records_organization_id_animal_id_admitted_at_i ON public.hospitalization_records USING btree (organization_id, animal_id, admitted_at);


--
-- Name: idx_appointments_org_animal_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_appointments_org_animal_time ON public.appointments USING btree (organization_id, animal_id, starts_at) WHERE (deleted_at IS NULL);


--
-- Name: idx_appointments_org_practitioner_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_appointments_org_practitioner_time ON public.appointments USING btree (organization_id, practitioner_id, starts_at) WHERE (deleted_at IS NULL);


--
-- Name: idx_appointments_org_room_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_appointments_org_room_time ON public.appointments USING btree (organization_id, room_id, starts_at) WHERE (deleted_at IS NULL);


--
-- Name: idx_clinical_records_org_animal_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_clinical_records_org_animal_type ON public.clinical_records USING btree (organization_id, animal_id, record_type);


--
-- Name: idx_clinical_records_org_encounter_type; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_clinical_records_org_encounter_type ON public.clinical_records USING btree (encounter_id, record_type);


--
-- Name: idx_inventory_movements_org_batch_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_inventory_movements_org_batch_time ON public.inventory_movements USING btree (organization_id, batch_id, occurred_at);


--
-- Name: idx_inventory_movements_org_item_time; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_inventory_movements_org_item_time ON public.inventory_movements USING btree (organization_id, inventory_item_id, occurred_at);


--
-- Name: idx_invoices_org_owner_status_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_invoices_org_owner_status_date ON public.invoices USING btree (organization_id, owner_id, status, issue_date);


--
-- Name: idx_medications_org_animal_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_medications_org_animal_status ON public.medications USING btree (organization_id, animal_id, status) WHERE (deleted_at IS NULL);


--
-- Name: idx_vaccinations_org_animal_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_vaccinations_org_animal_date ON public.vaccinations USING btree (organization_id, animal_id, administered_at) WHERE (deleted_at IS NULL);


--
-- Name: idx_vaccinations_org_batch; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_vaccinations_org_batch ON public.vaccinations USING btree (organization_id, batch_id) WHERE (deleted_at IS NULL);


--
-- Name: inventory_batches_inventory_item_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_batches_inventory_item_id_status_index ON public.inventory_batches USING btree (inventory_item_id, status);


--
-- Name: inventory_batches_org_item_batch_warehouse_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX inventory_batches_org_item_batch_warehouse_unique ON public.inventory_batches USING btree (organization_id, inventory_item_id, batch_number, COALESCE(warehouse_id, (0)::bigint));


--
-- Name: inventory_batches_organization_id_expiry_date_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_batches_organization_id_expiry_date_status_index ON public.inventory_batches USING btree (organization_id, expiry_date, status);


--
-- Name: inventory_batches_organization_id_warehouse_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_batches_organization_id_warehouse_id_index ON public.inventory_batches USING btree (organization_id, warehouse_id);


--
-- Name: inventory_items_organization_id_is_controlled_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_items_organization_id_is_controlled_index ON public.inventory_items USING btree (organization_id, is_controlled);


--
-- Name: inventory_items_organization_id_requires_batch_tracking_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_items_organization_id_requires_batch_tracking_index ON public.inventory_items USING btree (organization_id, requires_batch_tracking);


--
-- Name: inventory_items_organization_id_type_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_items_organization_id_type_is_active_index ON public.inventory_items USING btree (organization_id, type, is_active);


--
-- Name: inventory_movements_batch_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_batch_id_occurred_at_index ON public.inventory_movements USING btree (batch_id, occurred_at);


--
-- Name: inventory_movements_idempotency_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX inventory_movements_idempotency_unique ON public.inventory_movements USING btree (organization_id, idempotency_key) WHERE (idempotency_key IS NOT NULL);


--
-- Name: inventory_movements_inventory_item_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_inventory_item_id_occurred_at_index ON public.inventory_movements USING btree (inventory_item_id, occurred_at);


--
-- Name: inventory_movements_organization_id_destination_warehouse_id_oc; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_organization_id_destination_warehouse_id_oc ON public.inventory_movements USING btree (organization_id, destination_warehouse_id, occurred_at);


--
-- Name: inventory_movements_organization_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_organization_id_occurred_at_index ON public.inventory_movements USING btree (organization_id, occurred_at);


--
-- Name: inventory_movements_organization_id_source_warehouse_id_occurre; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_organization_id_source_warehouse_id_occurre ON public.inventory_movements USING btree (organization_id, source_warehouse_id, occurred_at);


--
-- Name: inventory_movements_performed_by_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_performed_by_occurred_at_index ON public.inventory_movements USING btree (performed_by, occurred_at);


--
-- Name: inventory_movements_transfer_ref_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_transfer_ref_index ON public.inventory_movements USING btree (transfer_ref);


--
-- Name: inventory_movements_type_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_movements_type_occurred_at_index ON public.inventory_movements USING btree (type, occurred_at);


--
-- Name: inventory_suppliers_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX inventory_suppliers_organization_id_is_active_index ON public.inventory_suppliers USING btree (organization_id, is_active);


--
-- Name: invoices_fiscal_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX invoices_fiscal_number_index ON public.invoices USING btree (fiscal_number);


--
-- Name: invoices_invoice_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX invoices_invoice_number_index ON public.invoices USING btree (invoice_number);


--
-- Name: invoices_organization_id_status_issue_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX invoices_organization_id_status_issue_date_index ON public.invoices USING btree (organization_id, status, issue_date);


--
-- Name: invoices_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX invoices_owner_id_status_index ON public.invoices USING btree (owner_id, status);


--
-- Name: lab_results_encounter_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lab_results_encounter_id_status_index ON public.lab_results USING btree (encounter_id, status);


--
-- Name: lab_results_organization_id_animal_id_reported_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lab_results_organization_id_animal_id_reported_at_index ON public.lab_results USING btree (organization_id, animal_id, reported_at);


--
-- Name: lab_results_test_code_reported_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lab_results_test_code_reported_at_index ON public.lab_results USING btree (test_code, reported_at);


--
-- Name: lab_samples_organization_id_collected_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lab_samples_organization_id_collected_at_index ON public.lab_samples USING btree (organization_id, collected_at);


--
-- Name: lab_samples_organization_id_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lab_samples_organization_id_owner_id_status_index ON public.lab_samples USING btree (organization_id, owner_id, status);


--
-- Name: lost_pet_reports_one_active_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX lost_pet_reports_one_active_unique ON public.lost_pet_reports USING btree (animal_id) WHERE ((status)::text = 'active'::text);


--
-- Name: lost_pet_reports_organization_id_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lost_pet_reports_organization_id_owner_id_status_index ON public.lost_pet_reports USING btree (organization_id, owner_id, status);


--
-- Name: lost_pet_reports_status_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lost_pet_reports_status_created_at_index ON public.lost_pet_reports USING btree (status, created_at);


--
-- Name: mail_rotation_stats_bucket_hour_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX mail_rotation_stats_bucket_hour_index ON public.mail_rotation_stats USING btree (bucket_hour);


--
-- Name: marketing_consents_active_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX marketing_consents_active_idx ON public.marketing_consents USING btree (organization_id, owner_id, purpose) WHERE (revoked_at IS NULL);


--
-- Name: marketing_consents_organization_id_purpose_revoked_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketing_consents_organization_id_purpose_revoked_at_index ON public.marketing_consents USING btree (organization_id, purpose, revoked_at);


--
-- Name: marketplace_items_attributes_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_attributes_gin_index ON public.marketplace_items USING gin (attributes jsonb_path_ops);


--
-- Name: marketplace_items_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_code_index ON public.marketplace_items USING btree (code);


--
-- Name: marketplace_items_directory_listing_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_directory_listing_id_is_active_index ON public.marketplace_items USING btree (directory_listing_id, is_active);


--
-- Name: marketplace_items_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_organization_id_is_active_index ON public.marketplace_items USING btree (organization_id, is_active);


--
-- Name: marketplace_items_tags_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_tags_gin_index ON public.marketplace_items USING gin (tags jsonb_path_ops);


--
-- Name: marketplace_items_type_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX marketplace_items_type_is_active_index ON public.marketplace_items USING btree (type, is_active);


--
-- Name: medications_organization_id_animal_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX medications_organization_id_animal_id_status_index ON public.medications USING btree (organization_id, animal_id, status);


--
-- Name: medications_organization_id_is_controlled_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX medications_organization_id_is_controlled_status_index ON public.medications USING btree (organization_id, is_controlled, status);


--
-- Name: medications_organization_id_prescriber_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX medications_organization_id_prescriber_id_started_at_index ON public.medications USING btree (organization_id, prescriber_id, started_at);


--
-- Name: memberships_organization_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX memberships_organization_id_status_index ON public.memberships USING btree (organization_id, status);


--
-- Name: notification_templates_organization_id_key_channel_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notification_templates_organization_id_key_channel_index ON public.notification_templates USING btree (organization_id, key, channel);


--
-- Name: notifications_channel_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notifications_channel_status_index ON public.notifications USING btree (channel, status);


--
-- Name: notifications_notifiable_type_notifiable_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notifications_notifiable_type_notifiable_id_status_index ON public.notifications USING btree (notifiable_type, notifiable_id, status);


--
-- Name: notifications_organization_id_status_scheduled_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX notifications_organization_id_status_scheduled_at_index ON public.notifications USING btree (organization_id, status, scheduled_at);


--
-- Name: organizations_parent_id_organization_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX organizations_parent_id_organization_type_index ON public.organizations USING btree (parent_id, organization_type);


--
-- Name: organizations_slug_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX organizations_slug_index ON public.organizations USING btree (slug);


--
-- Name: organizations_status_country_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX organizations_status_country_code_index ON public.organizations USING btree (status, country_code);


--
-- Name: outbox_events_event_type_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX outbox_events_event_type_occurred_at_index ON public.outbox_events USING btree (event_type, occurred_at);


--
-- Name: outbox_events_organization_id_status_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX outbox_events_organization_id_status_occurred_at_index ON public.outbox_events USING btree (organization_id, status, occurred_at);


--
-- Name: owner_account_requests_email_hash_kind_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_account_requests_email_hash_kind_status_index ON public.owner_account_requests USING btree (email_hash, kind, status);


--
-- Name: owner_account_requests_status_scheduled_for_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_account_requests_status_scheduled_for_index ON public.owner_account_requests USING btree (status, scheduled_for);


--
-- Name: owner_channel_link_tokens_owner_id_channel_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_channel_link_tokens_owner_id_channel_index ON public.owner_channel_link_tokens USING btree (owner_id, channel);


--
-- Name: owner_channel_links_channel_external_hash_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_channel_links_channel_external_hash_index ON public.owner_channel_links USING btree (channel, external_hash);


--
-- Name: owner_channel_links_organization_id_owner_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_channel_links_organization_id_owner_id_index ON public.owner_channel_links USING btree (organization_id, owner_id);


--
-- Name: owner_favorites_organization_id_owner_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_favorites_organization_id_owner_id_index ON public.owner_favorites USING btree (organization_id, owner_id);


--
-- Name: owner_favorites_practice_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX owner_favorites_practice_unique ON public.owner_favorites USING btree (owner_id, target_organization_id) WHERE (practitioner_id IS NULL);


--
-- Name: owner_favorites_practitioner_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX owner_favorites_practitioner_unique ON public.owner_favorites USING btree (owner_id, practitioner_id) WHERE (practitioner_id IS NOT NULL);


--
-- Name: owner_package_redemptions_live_appointment_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX owner_package_redemptions_live_appointment_idx ON public.owner_package_redemptions USING btree (appointment_id) WHERE ((reversed_at IS NULL) AND (appointment_id IS NOT NULL));


--
-- Name: owner_package_redemptions_owner_package_id_reversed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_package_redemptions_owner_package_id_reversed_at_index ON public.owner_package_redemptions USING btree (owner_package_id, reversed_at);


--
-- Name: owner_packages_organization_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_packages_organization_id_status_index ON public.owner_packages USING btree (organization_id, status);


--
-- Name: owner_packages_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owner_packages_owner_id_status_index ON public.owner_packages USING btree (owner_id, status);


--
-- Name: owners_organization_id_email_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owners_organization_id_email_index ON public.owners USING btree (organization_id, email);


--
-- Name: owners_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owners_organization_id_is_active_index ON public.owners USING btree (organization_id, is_active);


--
-- Name: owners_organization_id_phone_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owners_organization_id_phone_index ON public.owners USING btree (organization_id, phone);


--
-- Name: owners_organization_id_tax_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX owners_organization_id_tax_id_index ON public.owners USING btree (organization_id, tax_id);


--
-- Name: payments_invoice_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payments_invoice_id_status_index ON public.payments USING btree (invoice_id, status);


--
-- Name: payments_organization_id_status_paid_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payments_organization_id_status_paid_at_index ON public.payments USING btree (organization_id, status, paid_at);


--
-- Name: payments_payment_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payments_payment_number_index ON public.payments USING btree (payment_number);


--
-- Name: payments_transaction_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payments_transaction_id_index ON public.payments USING btree (transaction_id);


--
-- Name: personal_access_tokens_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_expires_at_index ON public.personal_access_tokens USING btree (expires_at);


--
-- Name: personal_access_tokens_tokenable_type_tokenable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);


--
-- Name: practitioners_calendar_feed_token_hash_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX practitioners_calendar_feed_token_hash_idx ON public.practitioners USING btree (calendar_feed_token_hash) WHERE (calendar_feed_token_hash IS NOT NULL);


--
-- Name: practitioners_license_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX practitioners_license_number_index ON public.practitioners USING btree (license_number);


--
-- Name: practitioners_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX practitioners_organization_id_is_active_index ON public.practitioners USING btree (organization_id, is_active);


--
-- Name: practitioners_organization_id_provider_role_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX practitioners_organization_id_provider_role_index ON public.practitioners USING btree (organization_id, provider_role);


--
-- Name: promo_banners_organization_id_is_active_sort_order_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX promo_banners_organization_id_is_active_sort_order_index ON public.promo_banners USING btree (organization_id, is_active, sort_order);


--
-- Name: recurrence_rules_organization_id_start_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX recurrence_rules_organization_id_start_date_index ON public.recurrence_rules USING btree (organization_id, start_date);


--
-- Name: reproductive_events_organization_id_expected_calving_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reproductive_events_organization_id_expected_calving_date_index ON public.reproductive_events USING btree (organization_id, expected_calving_date);


--
-- Name: reproductive_events_organization_id_farm_id_event_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reproductive_events_organization_id_farm_id_event_date_index ON public.reproductive_events USING btree (organization_id, farm_id, event_date);


--
-- Name: reviews_directory_listing_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reviews_directory_listing_id_status_index ON public.reviews USING btree (directory_listing_id, status);


--
-- Name: reviews_organization_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reviews_organization_id_status_index ON public.reviews USING btree (organization_id, status);


--
-- Name: reviews_owner_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reviews_owner_id_status_index ON public.reviews USING btree (owner_id, status);


--
-- Name: reviews_rating_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reviews_rating_status_index ON public.reviews USING btree (rating, status);


--
-- Name: rooms_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rooms_organization_id_is_active_index ON public.rooms USING btree (organization_id, is_active);


--
-- Name: rooms_organization_id_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX rooms_organization_id_type_index ON public.rooms USING btree (organization_id, type);


--
-- Name: schedules_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX schedules_organization_id_is_active_index ON public.schedules USING btree (organization_id, is_active);


--
-- Name: schedules_practitioner_id_day_of_week_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX schedules_practitioner_id_day_of_week_index ON public.schedules USING btree (practitioner_id, day_of_week);


--
-- Name: schedules_room_id_day_of_week_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX schedules_room_id_day_of_week_index ON public.schedules USING btree (room_id, day_of_week);


--
-- Name: service_packages_organization_id_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX service_packages_organization_id_is_active_index ON public.service_packages USING btree (organization_id, is_active);


--
-- Name: service_pricing_service_id_effective_from_effective_until_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX service_pricing_service_id_effective_from_effective_until_index ON public.service_pricing USING btree (service_id, effective_from, effective_until);


--
-- Name: service_resources_service_id_resource_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX service_resources_service_id_resource_type_index ON public.service_resources USING btree (service_id, resource_type);


--
-- Name: services_organization_id_is_emergency_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX services_organization_id_is_emergency_index ON public.services USING btree (organization_id, is_emergency);


--
-- Name: services_organization_id_is_surgery_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX services_organization_id_is_surgery_index ON public.services USING btree (organization_id, is_surgery);


--
-- Name: services_organization_id_type_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX services_organization_id_type_is_active_index ON public.services USING btree (organization_id, type, is_active);


--
-- Name: species_category_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX species_category_is_active_index ON public.species USING btree (category, is_active);


--
-- Name: stock_transfers_organization_id_status_shipped_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_transfers_organization_id_status_shipped_at_index ON public.stock_transfers USING btree (organization_id, status, shipped_at);


--
-- Name: stock_transfers_receiver_organization_id_status_shipped_at_inde; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_transfers_receiver_organization_id_status_shipped_at_inde ON public.stock_transfers USING btree (receiver_organization_id, status, shipped_at);


--
-- Name: subscription_payments_due_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX subscription_payments_due_idx ON public.subscription_payments USING btree (driver, status, due_on);


--
-- Name: subscription_payments_one_pending_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX subscription_payments_one_pending_idx ON public.subscription_payments USING btree (organization_id) WHERE ((status)::text = 'pending'::text);


--
-- Name: subscription_payments_org_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX subscription_payments_org_idx ON public.subscription_payments USING btree (organization_id, status);


--
-- Name: surgery_records_organization_id_animal_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX surgery_records_organization_id_animal_id_started_at_index ON public.surgery_records USING btree (organization_id, animal_id, started_at);


--
-- Name: surgery_records_procedure_code_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX surgery_records_procedure_code_started_at_index ON public.surgery_records USING btree (procedure_code, started_at);


--
-- Name: surgery_records_surgeon_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX surgery_records_surgeon_id_started_at_index ON public.surgery_records USING btree (surgeon_id, started_at);


--
-- Name: user_organizations_organization_id_is_default_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX user_organizations_organization_id_is_default_index ON public.user_organizations USING btree (organization_id, is_default);


--
-- Name: user_roles_organization_id_role_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX user_roles_organization_id_role_id_index ON public.user_roles USING btree (organization_id, role_id);


--
-- Name: users_status_email_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_status_email_index ON public.users USING btree (status, email);


--
-- Name: vaccination_certificates_certificate_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccination_certificates_certificate_number_index ON public.vaccination_certificates USING btree (certificate_number);


--
-- Name: vaccination_certificates_organization_id_animal_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccination_certificates_organization_id_animal_id_status_index ON public.vaccination_certificates USING btree (organization_id, animal_id, status);


--
-- Name: vaccination_certificates_qr_code_hash_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccination_certificates_qr_code_hash_index ON public.vaccination_certificates USING btree (qr_code_hash);


--
-- Name: vaccination_reminders_animal_id_due_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccination_reminders_animal_id_due_date_index ON public.vaccination_reminders USING btree (animal_id, due_date);


--
-- Name: vaccination_reminders_organization_id_due_date_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccination_reminders_organization_id_due_date_status_index ON public.vaccination_reminders USING btree (organization_id, due_date, status);


--
-- Name: vaccinations_certificate_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccinations_certificate_number_index ON public.vaccinations USING btree (certificate_number);


--
-- Name: vaccinations_next_due_at_organization_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccinations_next_due_at_organization_id_index ON public.vaccinations USING btree (next_due_at, organization_id);


--
-- Name: vaccinations_organization_id_animal_id_administered_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccinations_organization_id_animal_id_administered_at_index ON public.vaccinations USING btree (organization_id, animal_id, administered_at);


--
-- Name: vaccinations_organization_id_batch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccinations_organization_id_batch_id_index ON public.vaccinations USING btree (organization_id, batch_id);


--
-- Name: vaccines_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccines_is_active_index ON public.vaccines USING btree (is_active);


--
-- Name: vaccines_target_species_gin_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vaccines_target_species_gin_index ON public.vaccines USING gin (target_species jsonb_path_ops);


--
-- Name: vital_signs_animal_id_recorded_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vital_signs_animal_id_recorded_at_index ON public.vital_signs USING btree (animal_id, recorded_at);


--
-- Name: vital_signs_encounter_id_recorded_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vital_signs_encounter_id_recorded_at_index ON public.vital_signs USING btree (encounter_id, recorded_at);


--
-- Name: waitlist_animal_id_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX waitlist_animal_id_status_index ON public.waitlist USING btree (animal_id, status);


--
-- Name: waitlist_organization_id_status_preferred_date_from_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX waitlist_organization_id_status_preferred_date_from_index ON public.waitlist USING btree (organization_id, status, preferred_date_from);


--
-- Name: warehouses_one_default_per_org; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX warehouses_one_default_per_org ON public.warehouses USING btree (organization_id) WHERE (is_default AND (deleted_at IS NULL));


--
-- Name: warehouses_org_code_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX warehouses_org_code_unique ON public.warehouses USING btree (organization_id, code) WHERE (deleted_at IS NULL);


--
-- Name: warehouses_organization_id_kind_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouses_organization_id_kind_is_active_index ON public.warehouses USING btree (organization_id, kind, is_active);


--
-- Name: withdrawal_confirmations_organization_id_farm_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX withdrawal_confirmations_organization_id_farm_id_index ON public.withdrawal_confirmations USING btree (organization_id, farm_id);


--
-- Name: withdrawal_confirmations_organization_id_meat_until_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX withdrawal_confirmations_organization_id_meat_until_index ON public.withdrawal_confirmations USING btree (organization_id, meat_until);


--
-- Name: audit_logs_default_correlation_id_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_correlation_id_index ATTACH PARTITION public.audit_logs_default_correlation_id_idx;


--
-- Name: audit_logs_default_entity_type_entity_id_occurred_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_entity_type_entity_id_occurred_at_index ATTACH PARTITION public.audit_logs_default_entity_type_entity_id_occurred_at_idx;


--
-- Name: audit_logs_default_event_type_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_event_type_index ATTACH PARTITION public.audit_logs_default_event_type_idx;


--
-- Name: audit_logs_default_organization_id_occurred_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_organization_id_occurred_at_index ATTACH PARTITION public.audit_logs_default_organization_id_occurred_at_idx;


--
-- Name: audit_logs_default_pkey; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_pkey ATTACH PARTITION public.audit_logs_default_pkey;


--
-- Name: audit_logs_default_user_id_occurred_at_idx; Type: INDEX ATTACH; Schema: public; Owner: -
--

ALTER INDEX public.audit_logs_user_id_occurred_at_index ATTACH PARTITION public.audit_logs_default_user_id_occurred_at_idx;


--
-- Name: audit_logs audit_logs_append_only; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER audit_logs_append_only BEFORE DELETE OR UPDATE ON public.audit_logs FOR EACH ROW EXECUTE FUNCTION public.prevent_append_only_mutation();


--
-- Name: audit_logs_default audit_logs_default_no_truncate; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER audit_logs_default_no_truncate BEFORE TRUNCATE ON public.audit_logs_default FOR EACH STATEMENT EXECUTE FUNCTION public.prevent_append_only_mutation();


--
-- Name: audit_logs audit_logs_no_truncate; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER audit_logs_no_truncate BEFORE TRUNCATE ON public.audit_logs FOR EACH STATEMENT EXECUTE FUNCTION public.prevent_append_only_mutation();


--
-- Name: consent_audit_log consent_audit_log_append_only; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER consent_audit_log_append_only BEFORE DELETE OR UPDATE ON public.consent_audit_log FOR EACH ROW EXECUTE FUNCTION public.prevent_append_only_mutation();


--
-- Name: consent_audit_log consent_audit_log_no_truncate; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER consent_audit_log_no_truncate BEFORE TRUNCATE ON public.consent_audit_log FOR EACH STATEMENT EXECUTE FUNCTION public.prevent_append_only_mutation();


--
-- Name: stock_transfers stock_transfers_guard; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER stock_transfers_guard BEFORE UPDATE ON public.stock_transfers FOR EACH ROW EXECUTE FUNCTION public.stock_transfers_guard();


--
-- Name: absences absences_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: absences absences_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE CASCADE;


--
-- Name: absences absences_room_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.absences
    ADD CONSTRAINT absences_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE CASCADE;


--
-- Name: ai_usage_daily ai_usage_daily_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ai_usage_daily
    ADD CONSTRAINT ai_usage_daily_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: anesthesia_records anesthesia_records_anesthetist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_anesthetist_id_foreign FOREIGN KEY (anesthetist_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: anesthesia_records anesthesia_records_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: anesthesia_records anesthesia_records_clinical_record_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_clinical_record_id_foreign FOREIGN KEY (clinical_record_id) REFERENCES public.clinical_records(id) ON DELETE CASCADE;


--
-- Name: anesthesia_records anesthesia_records_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: anesthesia_records anesthesia_records_surgeon_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.anesthesia_records
    ADD CONSTRAINT anesthesia_records_surgeon_id_foreign FOREIGN KEY (surgeon_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: animal_allergies animal_allergies_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_allergies
    ADD CONSTRAINT animal_allergies_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_allergies animal_allergies_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_allergies
    ADD CONSTRAINT animal_allergies_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: animal_allergies animal_allergies_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_allergies
    ADD CONSTRAINT animal_allergies_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: animal_identities animal_identities_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_identities
    ADD CONSTRAINT animal_identities_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_identities animal_identities_country_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_identities
    ADD CONSTRAINT animal_identities_country_code_foreign FOREIGN KEY (country_code) REFERENCES public.countries(code) ON DELETE SET NULL;


--
-- Name: animal_locales animal_locales_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_locales
    ADD CONSTRAINT animal_locales_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_owner_profiles animal_owner_profiles_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles
    ADD CONSTRAINT animal_owner_profiles_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_owner_profiles animal_owner_profiles_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles
    ADD CONSTRAINT animal_owner_profiles_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: animal_owner_profiles animal_owner_profiles_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_owner_profiles
    ADD CONSTRAINT animal_owner_profiles_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: animal_public_profiles animal_public_profiles_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_public_profiles animal_public_profiles_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: animal_public_profiles animal_public_profiles_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_public_profiles
    ADD CONSTRAINT animal_public_profiles_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: animal_weights animal_weights_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_weights
    ADD CONSTRAINT animal_weights_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: animal_weights animal_weights_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_weights
    ADD CONSTRAINT animal_weights_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: animal_weights animal_weights_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animal_weights
    ADD CONSTRAINT animal_weights_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: animals animals_breed_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals
    ADD CONSTRAINT animals_breed_id_foreign FOREIGN KEY (breed_id) REFERENCES public.breeds(id) ON DELETE SET NULL;


--
-- Name: animals animals_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals
    ADD CONSTRAINT animals_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: animals animals_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals
    ADD CONSTRAINT animals_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: animals animals_species_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.animals
    ADD CONSTRAINT animals_species_id_foreign FOREIGN KEY (species_id) REFERENCES public.species(id) ON DELETE RESTRICT;


--
-- Name: api_keys api_keys_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: api_keys api_keys_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: api_keys api_keys_rotated_from_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_keys
    ADD CONSTRAINT api_keys_rotated_from_id_foreign FOREIGN KEY (rotated_from_id) REFERENCES public.api_keys(id) ON DELETE SET NULL;


--
-- Name: appointment_deposits appointment_deposits_applied_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_applied_invoice_id_foreign FOREIGN KEY (applied_invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: appointment_deposits appointment_deposits_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE CASCADE;


--
-- Name: appointment_deposits appointment_deposits_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: appointment_deposits appointment_deposits_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: appointment_deposits appointment_deposits_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: appointment_deposits appointment_deposits_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_deposits
    ADD CONSTRAINT appointment_deposits_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE SET NULL;


--
-- Name: appointment_resources appointment_resources_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_resources
    ADD CONSTRAINT appointment_resources_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE CASCADE;


--
-- Name: appointment_resources appointment_resources_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointment_resources
    ADD CONSTRAINT appointment_resources_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: appointments appointments_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: appointments appointments_confirmed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_confirmed_by_foreign FOREIGN KEY (confirmed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: appointments appointments_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: appointments appointments_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: appointments appointments_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: appointments appointments_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE SET NULL;


--
-- Name: appointments appointments_recurrence_rule_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_recurrence_rule_id_foreign FOREIGN KEY (recurrence_rule_id) REFERENCES public.recurrence_rules(id) ON DELETE SET NULL;


--
-- Name: appointments appointments_room_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE SET NULL;


--
-- Name: appointments appointments_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.appointments
    ADD CONSTRAINT appointments_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE RESTRICT;


--
-- Name: audit_logs audit_logs_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE public.audit_logs
    ADD CONSTRAINT audit_logs_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: audit_logs audit_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE public.audit_logs
    ADD CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: breeds breeds_species_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.breeds
    ADD CONSTRAINT breeds_species_id_foreign FOREIGN KEY (species_id) REFERENCES public.species(id) ON DELETE CASCADE;


--
-- Name: clinical_records clinical_records_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: clinical_records clinical_records_author_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_author_id_foreign FOREIGN KEY (author_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: clinical_records clinical_records_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE CASCADE;


--
-- Name: clinical_records clinical_records_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: clinical_records clinical_records_previous_version_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_previous_version_id_foreign FOREIGN KEY (previous_version_id) REFERENCES public.clinical_records(id) ON DELETE SET NULL;


--
-- Name: clinical_records clinical_records_signed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.clinical_records
    ADD CONSTRAINT clinical_records_signed_by_foreign FOREIGN KEY (signed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: consent_audit_log consent_audit_log_changed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consent_audit_log
    ADD CONSTRAINT consent_audit_log_changed_by_foreign FOREIGN KEY (changed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: consent_audit_log consent_audit_log_consent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consent_audit_log
    ADD CONSTRAINT consent_audit_log_consent_id_foreign FOREIGN KEY (consent_id) REFERENCES public.consents(id) ON DELETE CASCADE;


--
-- Name: consents consents_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents
    ADD CONSTRAINT consents_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: consents consents_granted_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents
    ADD CONSTRAINT consents_granted_by_foreign FOREIGN KEY (granted_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: consents consents_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents
    ADD CONSTRAINT consents_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: consents consents_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.consents
    ADD CONSTRAINT consents_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: data_sharing_requests data_sharing_requests_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: data_sharing_requests data_sharing_requests_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: data_sharing_requests data_sharing_requests_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: data_sharing_requests data_sharing_requests_responded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_responded_by_foreign FOREIGN KEY (responded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: data_sharing_requests data_sharing_requests_target_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.data_sharing_requests
    ADD CONSTRAINT data_sharing_requests_target_organization_id_foreign FOREIGN KEY (target_organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: deworming deworming_administered_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_administered_by_foreign FOREIGN KEY (administered_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: deworming deworming_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: deworming deworming_batch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES public.inventory_batches(id) ON DELETE SET NULL;


--
-- Name: deworming deworming_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: deworming deworming_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: deworming deworming_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: deworming deworming_product_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deworming
    ADD CONSTRAINT deworming_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.inventory_items(id) ON DELETE SET NULL;


--
-- Name: directory_claim_requests directory_claim_requests_created_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_claim_requests
    ADD CONSTRAINT directory_claim_requests_created_organization_id_foreign FOREIGN KEY (created_organization_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: directory_claim_requests directory_claim_requests_directory_profile_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_claim_requests
    ADD CONSTRAINT directory_claim_requests_directory_profile_id_foreign FOREIGN KEY (directory_profile_id) REFERENCES public.directory_profiles(id) ON DELETE CASCADE;


--
-- Name: directory_claim_requests directory_claim_requests_reviewed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_claim_requests
    ADD CONSTRAINT directory_claim_requests_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: directory_correction_requests directory_correction_requests_directory_profile_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_correction_requests
    ADD CONSTRAINT directory_correction_requests_directory_profile_id_foreign FOREIGN KEY (directory_profile_id) REFERENCES public.directory_profiles(id) ON DELETE CASCADE;


--
-- Name: directory_correction_requests directory_correction_requests_handled_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_correction_requests
    ADD CONSTRAINT directory_correction_requests_handled_by_foreign FOREIGN KEY (handled_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: directory_listing_locales directory_listing_locales_directory_listing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listing_locales
    ADD CONSTRAINT directory_listing_locales_directory_listing_id_foreign FOREIGN KEY (directory_listing_id) REFERENCES public.directory_listings(id) ON DELETE CASCADE;


--
-- Name: directory_listings directory_listings_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_listings
    ADD CONSTRAINT directory_listings_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: directory_profiles directory_profiles_city_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_profiles
    ADD CONSTRAINT directory_profiles_city_id_foreign FOREIGN KEY (city_id) REFERENCES public.geo_cities(id) ON DELETE SET NULL;


--
-- Name: directory_profiles directory_profiles_claimed_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.directory_profiles
    ADD CONSTRAINT directory_profiles_claimed_organization_id_foreign FOREIGN KEY (claimed_organization_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: document_shares document_shares_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_shares
    ADD CONSTRAINT document_shares_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: document_shares document_shares_document_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_shares
    ADD CONSTRAINT document_shares_document_id_foreign FOREIGN KEY (document_id) REFERENCES public.documents(id) ON DELETE CASCADE;


--
-- Name: documents documents_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: documents documents_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: documents documents_clinical_record_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_clinical_record_id_foreign FOREIGN KEY (clinical_record_id) REFERENCES public.clinical_records(id) ON DELETE SET NULL;


--
-- Name: documents documents_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: documents documents_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_invoice_id_foreign FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: documents documents_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: documents documents_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE SET NULL;


--
-- Name: documents documents_uploaded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_uploaded_by_foreign FOREIGN KEY (uploaded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: documents documents_vaccination_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.documents
    ADD CONSTRAINT documents_vaccination_id_foreign FOREIGN KEY (vaccination_id) REFERENCES public.vaccinations(id) ON DELETE SET NULL;


--
-- Name: emergency_cases emergency_cases_accepted_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_accepted_by_foreign FOREIGN KEY (accepted_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: emergency_cases emergency_cases_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: emergency_cases emergency_cases_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: emergency_cases emergency_cases_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE SET NULL;


--
-- Name: emergency_cases emergency_cases_routed_to_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_routed_to_organization_id_foreign FOREIGN KEY (routed_to_organization_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: emergency_cases emergency_cases_routed_to_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_cases
    ADD CONSTRAINT emergency_cases_routed_to_practitioner_id_foreign FOREIGN KEY (routed_to_practitioner_id) REFERENCES public.practitioners(id) ON DELETE SET NULL;


--
-- Name: emergency_duty_shifts emergency_duty_shifts_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_duty_shifts
    ADD CONSTRAINT emergency_duty_shifts_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: emergency_duty_shifts emergency_duty_shifts_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_duty_shifts
    ADD CONSTRAINT emergency_duty_shifts_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE CASCADE;


--
-- Name: emergency_routing_log emergency_routing_log_emergency_case_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_routing_log
    ADD CONSTRAINT emergency_routing_log_emergency_case_id_foreign FOREIGN KEY (emergency_case_id) REFERENCES public.emergency_cases(id) ON DELETE CASCADE;


--
-- Name: emergency_routing_log emergency_routing_log_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.emergency_routing_log
    ADD CONSTRAINT emergency_routing_log_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: encounters encounters_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: encounters encounters_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: encounters encounters_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: encounters encounters_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: encounters encounters_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE SET NULL;


--
-- Name: encounters encounters_room_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.encounters
    ADD CONSTRAINT encounters_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE SET NULL;


--
-- Name: farm_herds farm_herds_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farm_herds
    ADD CONSTRAINT farm_herds_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE CASCADE;


--
-- Name: farm_herds farm_herds_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farm_herds
    ADD CONSTRAINT farm_herds_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: farm_herds farm_herds_species_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farm_herds
    ADD CONSTRAINT farm_herds_species_id_foreign FOREIGN KEY (species_id) REFERENCES public.species(id) ON DELETE RESTRICT;


--
-- Name: farms farms_city_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farms
    ADD CONSTRAINT farms_city_id_foreign FOREIGN KEY (city_id) REFERENCES public.geo_cities(id) ON DELETE SET NULL;


--
-- Name: farms farms_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farms
    ADD CONSTRAINT farms_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: farms farms_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.farms
    ADD CONSTRAINT farms_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE SET NULL;


--
-- Name: fiscal_item_codes fiscal_item_codes_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_item_codes
    ADD CONSTRAINT fiscal_item_codes_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: fiscal_outbox fiscal_outbox_invoice_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox
    ADD CONSTRAINT fiscal_outbox_invoice_id_fkey FOREIGN KEY (invoice_id) REFERENCES public.invoices(id);


--
-- Name: fiscal_outbox fiscal_outbox_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_outbox
    ADD CONSTRAINT fiscal_outbox_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: fiscal_receipts fiscal_receipts_invoice_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts
    ADD CONSTRAINT fiscal_receipts_invoice_id_fkey FOREIGN KEY (invoice_id) REFERENCES public.invoices(id);


--
-- Name: fiscal_receipts fiscal_receipts_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts
    ADD CONSTRAINT fiscal_receipts_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: fiscal_receipts fiscal_receipts_outbox_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_receipts
    ADD CONSTRAINT fiscal_receipts_outbox_id_fkey FOREIGN KEY (outbox_id) REFERENCES public.fiscal_outbox(id);


--
-- Name: fiscal_settings fiscal_settings_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscal_settings
    ADD CONSTRAINT fiscal_settings_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: fiscalization_log fiscalization_log_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscalization_log
    ADD CONSTRAINT fiscalization_log_invoice_id_foreign FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: fiscalization_log fiscalization_log_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fiscalization_log
    ADD CONSTRAINT fiscalization_log_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: herd_animals herd_animals_farm_herd_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_farm_herd_id_foreign FOREIGN KEY (farm_herd_id) REFERENCES public.farm_herds(id) ON DELETE SET NULL;


--
-- Name: herd_animals herd_animals_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE CASCADE;


--
-- Name: herd_animals herd_animals_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: herd_animals herd_animals_species_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_animals
    ADD CONSTRAINT herd_animals_species_id_foreign FOREIGN KEY (species_id) REFERENCES public.species(id) ON DELETE RESTRICT;


--
-- Name: herd_health_events herd_health_events_farm_herd_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_farm_herd_id_foreign FOREIGN KEY (farm_herd_id) REFERENCES public.farm_herds(id) ON DELETE SET NULL;


--
-- Name: herd_health_events herd_health_events_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE CASCADE;


--
-- Name: herd_health_events herd_health_events_herd_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_herd_animal_id_foreign FOREIGN KEY (herd_animal_id) REFERENCES public.herd_animals(id) ON DELETE SET NULL;


--
-- Name: herd_health_events herd_health_events_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: herd_health_events herd_health_events_performed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_performed_by_foreign FOREIGN KEY (performed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: herd_health_events herd_health_events_withdrawal_confirmation_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.herd_health_events
    ADD CONSTRAINT herd_health_events_withdrawal_confirmation_id_foreign FOREIGN KEY (withdrawal_confirmation_id) REFERENCES public.withdrawal_confirmations(id) ON DELETE SET NULL;


--
-- Name: hospitalization_records hospitalization_records_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: hospitalization_records hospitalization_records_attending_vet_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_attending_vet_id_foreign FOREIGN KEY (attending_vet_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: hospitalization_records hospitalization_records_cage_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_cage_id_foreign FOREIGN KEY (cage_id) REFERENCES public.rooms(id) ON DELETE SET NULL;


--
-- Name: hospitalization_records hospitalization_records_clinical_record_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_clinical_record_id_foreign FOREIGN KEY (clinical_record_id) REFERENCES public.clinical_records(id) ON DELETE CASCADE;


--
-- Name: hospitalization_records hospitalization_records_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.hospitalization_records
    ADD CONSTRAINT hospitalization_records_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: inventory_batches inventory_batches_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_batches
    ADD CONSTRAINT inventory_batches_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id) ON DELETE CASCADE;


--
-- Name: inventory_batches inventory_batches_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_batches
    ADD CONSTRAINT inventory_batches_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: inventory_batches inventory_batches_warehouse_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_batches
    ADD CONSTRAINT inventory_batches_warehouse_fk FOREIGN KEY (warehouse_id, organization_id) REFERENCES public.warehouses(id, organization_id) ON DELETE RESTRICT;


--
-- Name: inventory_items inventory_items_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_items
    ADD CONSTRAINT inventory_items_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: inventory_movements inventory_movements_batch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES public.inventory_batches(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_destination_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_destination_location_id_foreign FOREIGN KEY (destination_location_id) REFERENCES public.rooms(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_destination_warehouse_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_destination_warehouse_fk FOREIGN KEY (destination_warehouse_id, organization_id) REFERENCES public.warehouses(id, organization_id) ON DELETE RESTRICT;


--
-- Name: inventory_movements inventory_movements_inventory_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_inventory_item_id_foreign FOREIGN KEY (inventory_item_id) REFERENCES public.inventory_items(id) ON DELETE CASCADE;


--
-- Name: inventory_movements inventory_movements_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: inventory_movements inventory_movements_performed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_performed_by_foreign FOREIGN KEY (performed_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: inventory_movements inventory_movements_related_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_related_animal_id_foreign FOREIGN KEY (related_animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_related_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_related_encounter_id_foreign FOREIGN KEY (related_encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_related_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_related_invoice_id_foreign FOREIGN KEY (related_invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_related_medication_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_related_medication_id_foreign FOREIGN KEY (related_medication_id) REFERENCES public.medications(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_source_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_source_location_id_foreign FOREIGN KEY (source_location_id) REFERENCES public.rooms(id) ON DELETE SET NULL;


--
-- Name: inventory_movements inventory_movements_source_warehouse_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_source_warehouse_fk FOREIGN KEY (source_warehouse_id, organization_id) REFERENCES public.warehouses(id, organization_id) ON DELETE RESTRICT;


--
-- Name: inventory_movements inventory_movements_verified_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_movements
    ADD CONSTRAINT inventory_movements_verified_by_foreign FOREIGN KEY (verified_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: inventory_suppliers inventory_suppliers_country_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_suppliers
    ADD CONSTRAINT inventory_suppliers_country_code_foreign FOREIGN KEY (country_code) REFERENCES public.countries(code) ON DELETE SET NULL;


--
-- Name: inventory_suppliers inventory_suppliers_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inventory_suppliers
    ADD CONSTRAINT inventory_suppliers_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: invoices invoices_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: invoices invoices_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: invoices invoices_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: invoices invoices_issued_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_issued_by_foreign FOREIGN KEY (issued_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: invoices invoices_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: invoices invoices_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoices
    ADD CONSTRAINT invoices_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: lab_results lab_results_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results
    ADD CONSTRAINT lab_results_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: lab_results lab_results_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results
    ADD CONSTRAINT lab_results_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: lab_results lab_results_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results
    ADD CONSTRAINT lab_results_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: lab_results lab_results_requested_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_results
    ADD CONSTRAINT lab_results_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_collected_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_collected_by_foreign FOREIGN KEY (collected_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_farm_herd_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_farm_herd_id_foreign FOREIGN KEY (farm_herd_id) REFERENCES public.farm_herds(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_herd_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_herd_animal_id_foreign FOREIGN KEY (herd_animal_id) REFERENCES public.herd_animals(id) ON DELETE SET NULL;


--
-- Name: lab_samples lab_samples_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: lab_samples lab_samples_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: lab_samples lab_samples_result_document_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lab_samples
    ADD CONSTRAINT lab_samples_result_document_id_foreign FOREIGN KEY (result_document_id) REFERENCES public.documents(id) ON DELETE SET NULL;


--
-- Name: lost_pet_reports lost_pet_reports_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports
    ADD CONSTRAINT lost_pet_reports_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: lost_pet_reports lost_pet_reports_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports
    ADD CONSTRAINT lost_pet_reports_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: lost_pet_reports lost_pet_reports_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lost_pet_reports
    ADD CONSTRAINT lost_pet_reports_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: marketing_consents marketing_consents_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents
    ADD CONSTRAINT marketing_consents_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: marketing_consents marketing_consents_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents
    ADD CONSTRAINT marketing_consents_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: marketing_consents marketing_consents_recorded_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents
    ADD CONSTRAINT marketing_consents_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: marketing_consents marketing_consents_revoked_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketing_consents
    ADD CONSTRAINT marketing_consents_revoked_by_user_id_foreign FOREIGN KEY (revoked_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: marketplace_item_locales marketplace_item_locales_marketplace_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_item_locales
    ADD CONSTRAINT marketplace_item_locales_marketplace_item_id_foreign FOREIGN KEY (marketplace_item_id) REFERENCES public.marketplace_items(id) ON DELETE CASCADE;


--
-- Name: marketplace_items marketplace_items_directory_listing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_items
    ADD CONSTRAINT marketplace_items_directory_listing_id_foreign FOREIGN KEY (directory_listing_id) REFERENCES public.directory_listings(id) ON DELETE SET NULL;


--
-- Name: marketplace_items marketplace_items_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.marketplace_items
    ADD CONSTRAINT marketplace_items_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: medications medications_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: medications medications_clinical_record_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_clinical_record_id_foreign FOREIGN KEY (clinical_record_id) REFERENCES public.clinical_records(id) ON DELETE SET NULL;


--
-- Name: medications medications_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: medications medications_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: medications medications_prescriber_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.medications
    ADD CONSTRAINT medications_prescriber_id_foreign FOREIGN KEY (prescriber_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: memberships memberships_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.memberships
    ADD CONSTRAINT memberships_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: notification_templates notification_templates_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notification_templates
    ADD CONSTRAINT notification_templates_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: notifications notifications_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: notifications notifications_template_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.notifications
    ADD CONSTRAINT notifications_template_id_foreign FOREIGN KEY (template_id) REFERENCES public.notification_templates(id) ON DELETE SET NULL;


--
-- Name: organization_channel_settings organization_channel_settings_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_channel_settings
    ADD CONSTRAINT organization_channel_settings_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: organization_channel_settings organization_channel_settings_updated_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_channel_settings
    ADD CONSTRAINT organization_channel_settings_updated_by_user_id_foreign FOREIGN KEY (updated_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: organization_locales organization_locales_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organization_locales
    ADD CONSTRAINT organization_locales_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: organizations organizations_city_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_city_id_foreign FOREIGN KEY (city_id) REFERENCES public.geo_cities(id) ON DELETE SET NULL;


--
-- Name: organizations organizations_country_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_country_code_foreign FOREIGN KEY (country_code) REFERENCES public.countries(code) ON DELETE SET NULL;


--
-- Name: organizations organizations_parent_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.organizations
    ADD CONSTRAINT organizations_parent_id_foreign FOREIGN KEY (parent_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: outbox_events outbox_events_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.outbox_events
    ADD CONSTRAINT outbox_events_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE SET NULL;


--
-- Name: owner_animal owner_animal_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_animal
    ADD CONSTRAINT owner_animal_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: owner_animal owner_animal_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_animal
    ADD CONSTRAINT owner_animal_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens
    ADD CONSTRAINT owner_channel_link_tokens_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens
    ADD CONSTRAINT owner_channel_link_tokens_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_link_tokens
    ADD CONSTRAINT owner_channel_link_tokens_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_channel_links owner_channel_links_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_links
    ADD CONSTRAINT owner_channel_links_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_channel_links owner_channel_links_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_channel_links
    ADD CONSTRAINT owner_channel_links_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_devices owner_devices_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_devices
    ADD CONSTRAINT owner_devices_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_devices owner_devices_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_devices
    ADD CONSTRAINT owner_devices_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_favorites owner_favorites_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites
    ADD CONSTRAINT owner_favorites_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_favorites owner_favorites_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites
    ADD CONSTRAINT owner_favorites_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_favorites owner_favorites_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites
    ADD CONSTRAINT owner_favorites_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE CASCADE;


--
-- Name: owner_favorites owner_favorites_target_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_favorites
    ADD CONSTRAINT owner_favorites_target_organization_id_foreign FOREIGN KEY (target_organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_locales owner_locales_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_locales
    ADD CONSTRAINT owner_locales_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_package_redemptions owner_package_redemptions_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions
    ADD CONSTRAINT owner_package_redemptions_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: owner_package_redemptions owner_package_redemptions_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions
    ADD CONSTRAINT owner_package_redemptions_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_package_redemptions owner_package_redemptions_owner_package_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions
    ADD CONSTRAINT owner_package_redemptions_owner_package_id_foreign FOREIGN KEY (owner_package_id) REFERENCES public.owner_packages(id) ON DELETE CASCADE;


--
-- Name: owner_package_redemptions owner_package_redemptions_redeemed_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_package_redemptions
    ADD CONSTRAINT owner_package_redemptions_redeemed_by_user_id_foreign FOREIGN KEY (redeemed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: owner_packages owner_packages_created_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_created_by_user_id_foreign FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: owner_packages owner_packages_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_invoice_id_foreign FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE SET NULL;


--
-- Name: owner_packages owner_packages_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owner_packages owner_packages_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: owner_packages owner_packages_service_package_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owner_packages
    ADD CONSTRAINT owner_packages_service_package_id_foreign FOREIGN KEY (service_package_id) REFERENCES public.service_packages(id) ON DELETE SET NULL;


--
-- Name: owners owners_city_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners
    ADD CONSTRAINT owners_city_id_foreign FOREIGN KEY (city_id) REFERENCES public.geo_cities(id) ON DELETE SET NULL;


--
-- Name: owners owners_country_code_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners
    ADD CONSTRAINT owners_country_code_foreign FOREIGN KEY (country_code) REFERENCES public.countries(code) ON DELETE SET NULL;


--
-- Name: owners owners_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners
    ADD CONSTRAINT owners_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: owners owners_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.owners
    ADD CONSTRAINT owners_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: payments payments_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_invoice_id_foreign FOREIGN KEY (invoice_id) REFERENCES public.invoices(id) ON DELETE CASCADE;


--
-- Name: payments payments_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: payments payments_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payments
    ADD CONSTRAINT payments_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: practitioner_locales practitioner_locales_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioner_locales
    ADD CONSTRAINT practitioner_locales_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE CASCADE;


--
-- Name: practitioners practitioners_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioners
    ADD CONSTRAINT practitioners_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: practitioners practitioners_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.practitioners
    ADD CONSTRAINT practitioners_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: promo_banners promo_banners_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_banners
    ADD CONSTRAINT promo_banners_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: promo_banners promo_banners_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.promo_banners
    ADD CONSTRAINT promo_banners_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE SET NULL;


--
-- Name: recurrence_rules recurrence_rules_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.recurrence_rules
    ADD CONSTRAINT recurrence_rules_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: reproductive_events reproductive_events_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events
    ADD CONSTRAINT reproductive_events_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE CASCADE;


--
-- Name: reproductive_events reproductive_events_herd_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events
    ADD CONSTRAINT reproductive_events_herd_animal_id_foreign FOREIGN KEY (herd_animal_id) REFERENCES public.herd_animals(id) ON DELETE CASCADE;


--
-- Name: reproductive_events reproductive_events_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events
    ADD CONSTRAINT reproductive_events_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: reproductive_events reproductive_events_recorded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reproductive_events
    ADD CONSTRAINT reproductive_events_recorded_by_foreign FOREIGN KEY (recorded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: review_helpful_votes review_helpful_votes_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review_helpful_votes
    ADD CONSTRAINT review_helpful_votes_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: review_helpful_votes review_helpful_votes_review_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.review_helpful_votes
    ADD CONSTRAINT review_helpful_votes_review_id_foreign FOREIGN KEY (review_id) REFERENCES public.reviews(id) ON DELETE CASCADE;


--
-- Name: reviews reviews_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: reviews reviews_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_appointment_id_foreign FOREIGN KEY (appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: reviews reviews_directory_listing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_directory_listing_id_foreign FOREIGN KEY (directory_listing_id) REFERENCES public.directory_listings(id) ON DELETE SET NULL;


--
-- Name: reviews reviews_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: reviews reviews_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: reviews reviews_responded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_responded_by_foreign FOREIGN KEY (responded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: room_locales room_locales_room_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.room_locales
    ADD CONSTRAINT room_locales_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE CASCADE;


--
-- Name: rooms rooms_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: schedules schedules_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: schedules schedules_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_practitioner_id_foreign FOREIGN KEY (practitioner_id) REFERENCES public.practitioners(id) ON DELETE CASCADE;


--
-- Name: schedules schedules_room_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE CASCADE;


--
-- Name: service_locales service_locales_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_locales
    ADD CONSTRAINT service_locales_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE CASCADE;


--
-- Name: service_packages service_packages_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_packages
    ADD CONSTRAINT service_packages_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: service_pricing service_pricing_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_pricing
    ADD CONSTRAINT service_pricing_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: service_pricing service_pricing_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_pricing
    ADD CONSTRAINT service_pricing_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE CASCADE;


--
-- Name: service_resources service_resources_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.service_resources
    ADD CONSTRAINT service_resources_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE CASCADE;


--
-- Name: services services_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.services
    ADD CONSTRAINT services_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: stock_transfers stock_transfers_closed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_closed_by_foreign FOREIGN KEY (closed_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: stock_transfers stock_transfers_destination_warehouse_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_destination_warehouse_fk FOREIGN KEY (destination_warehouse_id, receiver_organization_id) REFERENCES public.warehouses(id, organization_id) ON DELETE RESTRICT;


--
-- Name: stock_transfers stock_transfers_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: stock_transfers stock_transfers_received_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_received_by_foreign FOREIGN KEY (received_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: stock_transfers stock_transfers_receiver_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_receiver_fk FOREIGN KEY (receiver_organization_id) REFERENCES public.organizations(id) ON DELETE RESTRICT;


--
-- Name: stock_transfers stock_transfers_shipped_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_shipped_by_foreign FOREIGN KEY (shipped_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: stock_transfers stock_transfers_source_warehouse_fk; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_transfers
    ADD CONSTRAINT stock_transfers_source_warehouse_fk FOREIGN KEY (source_warehouse_id, organization_id) REFERENCES public.warehouses(id, organization_id) ON DELETE RESTRICT;


--
-- Name: subscription_payments subscription_payments_confirmed_by_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments
    ADD CONSTRAINT subscription_payments_confirmed_by_user_id_fkey FOREIGN KEY (confirmed_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: subscription_payments subscription_payments_created_by_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments
    ADD CONSTRAINT subscription_payments_created_by_user_id_fkey FOREIGN KEY (created_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: subscription_payments subscription_payments_organization_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subscription_payments
    ADD CONSTRAINT subscription_payments_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: surgery_records surgery_records_anesthetist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_anesthetist_id_foreign FOREIGN KEY (anesthetist_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: surgery_records surgery_records_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: surgery_records surgery_records_assistant_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_assistant_id_foreign FOREIGN KEY (assistant_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: surgery_records surgery_records_clinical_record_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_clinical_record_id_foreign FOREIGN KEY (clinical_record_id) REFERENCES public.clinical_records(id) ON DELETE CASCADE;


--
-- Name: surgery_records surgery_records_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: surgery_records surgery_records_surgeon_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.surgery_records
    ADD CONSTRAINT surgery_records_surgeon_id_foreign FOREIGN KEY (surgeon_id) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: user_organizations user_organizations_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_organizations
    ADD CONSTRAINT user_organizations_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: user_organizations user_organizations_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_organizations
    ADD CONSTRAINT user_organizations_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: user_roles user_roles_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles
    ADD CONSTRAINT user_roles_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: user_roles user_roles_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles
    ADD CONSTRAINT user_roles_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: user_roles user_roles_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.user_roles
    ADD CONSTRAINT user_roles_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: vaccination_certificates vaccination_certificates_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: vaccination_certificates vaccination_certificates_issued_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_issued_by_foreign FOREIGN KEY (issued_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: vaccination_certificates vaccination_certificates_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: vaccination_certificates vaccination_certificates_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_certificates
    ADD CONSTRAINT vaccination_certificates_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: vaccination_reminders vaccination_reminders_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders
    ADD CONSTRAINT vaccination_reminders_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: vaccination_reminders vaccination_reminders_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders
    ADD CONSTRAINT vaccination_reminders_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: vaccination_reminders vaccination_reminders_vaccination_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders
    ADD CONSTRAINT vaccination_reminders_vaccination_id_foreign FOREIGN KEY (vaccination_id) REFERENCES public.vaccinations(id) ON DELETE SET NULL;


--
-- Name: vaccination_reminders vaccination_reminders_vaccine_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccination_reminders
    ADD CONSTRAINT vaccination_reminders_vaccine_id_foreign FOREIGN KEY (vaccine_id) REFERENCES public.vaccines(id) ON DELETE RESTRICT;


--
-- Name: vaccinations vaccinations_administered_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_administered_by_foreign FOREIGN KEY (administered_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: vaccinations vaccinations_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: vaccinations vaccinations_batch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES public.inventory_batches(id) ON DELETE SET NULL;


--
-- Name: vaccinations vaccinations_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE SET NULL;


--
-- Name: vaccinations vaccinations_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: vaccinations vaccinations_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: vaccinations vaccinations_vaccine_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vaccinations
    ADD CONSTRAINT vaccinations_vaccine_id_foreign FOREIGN KEY (vaccine_id) REFERENCES public.vaccines(id) ON DELETE RESTRICT;


--
-- Name: vital_signs vital_signs_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs
    ADD CONSTRAINT vital_signs_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: vital_signs vital_signs_encounter_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs
    ADD CONSTRAINT vital_signs_encounter_id_foreign FOREIGN KEY (encounter_id) REFERENCES public.encounters(id) ON DELETE CASCADE;


--
-- Name: vital_signs vital_signs_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs
    ADD CONSTRAINT vital_signs_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: vital_signs vital_signs_recorded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vital_signs
    ADD CONSTRAINT vital_signs_recorded_by_foreign FOREIGN KEY (recorded_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: waitlist waitlist_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE CASCADE;


--
-- Name: waitlist waitlist_booked_appointment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_booked_appointment_id_foreign FOREIGN KEY (booked_appointment_id) REFERENCES public.appointments(id) ON DELETE SET NULL;


--
-- Name: waitlist waitlist_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: waitlist waitlist_owner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_owner_id_foreign FOREIGN KEY (owner_id) REFERENCES public.owners(id) ON DELETE CASCADE;


--
-- Name: waitlist waitlist_preferred_practitioner_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_preferred_practitioner_id_foreign FOREIGN KEY (preferred_practitioner_id) REFERENCES public.practitioners(id) ON DELETE SET NULL;


--
-- Name: waitlist waitlist_service_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.waitlist
    ADD CONSTRAINT waitlist_service_id_foreign FOREIGN KEY (service_id) REFERENCES public.services(id) ON DELETE RESTRICT;


--
-- Name: warehouses warehouses_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouses
    ADD CONSTRAINT warehouses_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: withdrawal_confirmations withdrawal_confirmations_animal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_animal_id_foreign FOREIGN KEY (animal_id) REFERENCES public.animals(id) ON DELETE SET NULL;


--
-- Name: withdrawal_confirmations withdrawal_confirmations_confirmed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_confirmed_by_foreign FOREIGN KEY (confirmed_by) REFERENCES public.users(id) ON DELETE RESTRICT;


--
-- Name: withdrawal_confirmations withdrawal_confirmations_farm_herd_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_farm_herd_id_foreign FOREIGN KEY (farm_herd_id) REFERENCES public.farm_herds(id) ON DELETE SET NULL;


--
-- Name: withdrawal_confirmations withdrawal_confirmations_farm_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_farm_id_foreign FOREIGN KEY (farm_id) REFERENCES public.farms(id) ON DELETE CASCADE;


--
-- Name: withdrawal_confirmations withdrawal_confirmations_organization_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_confirmations
    ADD CONSTRAINT withdrawal_confirmations_organization_id_foreign FOREIGN KEY (organization_id) REFERENCES public.organizations(id) ON DELETE CASCADE;


--
-- Name: withdrawal_rule_catalogues withdrawal_rule_catalogues_verified_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.withdrawal_rule_catalogues
    ADD CONSTRAINT withdrawal_rule_catalogues_verified_by_foreign FOREIGN KEY (verified_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: absences; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.absences ENABLE ROW LEVEL SECURITY;

--
-- Name: absences absences_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY absences_org_isolation ON public.absences USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: ai_usage_daily; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.ai_usage_daily ENABLE ROW LEVEL SECURITY;

--
-- Name: ai_usage_daily ai_usage_daily_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY ai_usage_daily_org_isolation ON public.ai_usage_daily USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: anesthesia_records; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.anesthesia_records ENABLE ROW LEVEL SECURITY;

--
-- Name: anesthesia_records anesthesia_records_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY anesthesia_records_org_isolation ON public.anesthesia_records USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animal_allergies; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_allergies ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_allergies animal_allergies_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_allergies_org_isolation ON public.animal_allergies USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animal_allergies animal_allergies_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_allergies_owner_select ON public.animal_allergies FOR SELECT USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids)));


--
-- Name: animal_identities; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_identities ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_identities animal_identities_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_identities_org_isolation ON public.animal_identities USING ((animal_id IN ( SELECT animals.id
   FROM public.animals
  WHERE (animals.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))) WITH CHECK ((animal_id IN ( SELECT animals.id
   FROM public.animals
  WHERE (animals.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))));


--
-- Name: animal_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_locales animal_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_locales_parent_isolation ON public.animal_locales USING ((EXISTS ( SELECT 1
   FROM public.animals p
  WHERE ((p.id = animal_locales.animal_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.animals p
  WHERE ((p.id = animal_locales.animal_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: animal_owner_profiles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_owner_profiles ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_owner_profiles animal_owner_profiles_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_owner_profiles_org_isolation ON public.animal_owner_profiles USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animal_owner_profiles animal_owner_profiles_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_owner_profiles_owner_insert ON public.animal_owner_profiles FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: animal_owner_profiles animal_owner_profiles_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_owner_profiles_owner_select ON public.animal_owner_profiles FOR SELECT USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids)));


--
-- Name: animal_owner_profiles animal_owner_profiles_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_owner_profiles_owner_update ON public.animal_owner_profiles FOR UPDATE USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: animal_public_profiles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_public_profiles ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_public_profiles animal_public_profiles_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_public_profiles_org_isolation ON public.animal_public_profiles USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animal_public_profiles animal_public_profiles_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_public_profiles_owner_insert ON public.animal_public_profiles FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: animal_public_profiles animal_public_profiles_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_public_profiles_owner_select ON public.animal_public_profiles FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: animal_public_profiles animal_public_profiles_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_public_profiles_owner_update ON public.animal_public_profiles FOR UPDATE USING ((owner_id = public.app_current_owner_id())) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: animal_weights; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animal_weights ENABLE ROW LEVEL SECURITY;

--
-- Name: animal_weights animal_weights_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_weights_org_isolation ON public.animal_weights USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animal_weights animal_weights_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animal_weights_owner_select ON public.animal_weights FOR SELECT USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids)));


--
-- Name: animals; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.animals ENABLE ROW LEVEL SECURITY;

--
-- Name: animals animals_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animals_org_isolation ON public.animals USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: animals animals_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY animals_owner_select ON public.animals FOR SELECT USING (((deleted_at IS NULL) AND ((owner_id = public.app_current_owner_id()) OR (EXISTS ( SELECT 1
   FROM public.owner_animal oa
  WHERE ((oa.animal_id = animals.id) AND (oa.owner_id = public.app_current_owner_id())))))));


--
-- Name: api_keys; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.api_keys ENABLE ROW LEVEL SECURITY;

--
-- Name: api_keys api_keys_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY api_keys_org_isolation ON public.api_keys USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: appointment_deposits; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.appointment_deposits ENABLE ROW LEVEL SECURITY;

--
-- Name: appointment_deposits appointment_deposits_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY appointment_deposits_org_isolation ON public.appointment_deposits USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: appointment_deposits appointment_deposits_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY appointment_deposits_owner_select ON public.appointment_deposits FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: appointment_resources; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.appointment_resources ENABLE ROW LEVEL SECURITY;

--
-- Name: appointment_resources appointment_resources_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY appointment_resources_org_isolation ON public.appointment_resources USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: appointments; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.appointments ENABLE ROW LEVEL SECURITY;

--
-- Name: appointments appointments_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY appointments_org_isolation ON public.appointments USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: appointments appointments_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY appointments_owner_select ON public.appointments FOR SELECT USING (((owner_id = public.app_current_owner_id()) AND (deleted_at IS NULL)));


--
-- Name: audit_logs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.audit_logs ENABLE ROW LEVEL SECURITY;

--
-- Name: audit_logs audit_logs_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY audit_logs_insert ON public.audit_logs FOR INSERT WITH CHECK (((organization_id IS NULL) OR (organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: audit_logs audit_logs_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY audit_logs_owner_insert ON public.audit_logs FOR INSERT WITH CHECK ((organization_id = public.app_current_owner_org_id()));


--
-- Name: audit_logs audit_logs_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY audit_logs_select ON public.audit_logs FOR SELECT USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: breeds; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.breeds ENABLE ROW LEVEL SECURITY;

--
-- Name: breeds breeds_global_read; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY breeds_global_read ON public.breeds FOR SELECT USING (true);


--
-- Name: breeds breeds_platform_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY breeds_platform_write ON public.breeds USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: channel_webhook_events; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.channel_webhook_events ENABLE ROW LEVEL SECURITY;

--
-- Name: channel_webhook_events channel_webhook_events_system_only; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY channel_webhook_events_system_only ON public.channel_webhook_events USING (false) WITH CHECK (false);


--
-- Name: clinical_records; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.clinical_records ENABLE ROW LEVEL SECURITY;

--
-- Name: clinical_records clinical_records_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY clinical_records_org_isolation ON public.clinical_records USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: clinical_records clinical_records_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY clinical_records_owner_select ON public.clinical_records FOR SELECT USING ((((status)::text = 'signed'::text) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: consent_audit_log; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.consent_audit_log ENABLE ROW LEVEL SECURITY;

--
-- Name: consent_audit_log consent_audit_log_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consent_audit_log_owner_insert ON public.consent_audit_log FOR INSERT WITH CHECK ((EXISTS ( SELECT 1
   FROM public.consents c
  WHERE ((c.id = consent_audit_log.consent_id) AND (c.owner_id = public.app_current_owner_id())))));


--
-- Name: consent_audit_log consent_audit_log_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consent_audit_log_owner_select ON public.consent_audit_log FOR SELECT USING ((EXISTS ( SELECT 1
   FROM public.consents c
  WHERE ((c.id = consent_audit_log.consent_id) AND (c.owner_id = public.app_current_owner_id())))));


--
-- Name: consent_audit_log consent_audit_log_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consent_audit_log_parent_isolation ON public.consent_audit_log USING ((EXISTS ( SELECT 1
   FROM public.consents p
  WHERE ((p.id = consent_audit_log.consent_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.consents p
  WHERE ((p.id = consent_audit_log.consent_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: consents; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.consents ENABLE ROW LEVEL SECURITY;

--
-- Name: consents consents_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consents_org_isolation ON public.consents USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: consents consents_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consents_owner_insert ON public.consents FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: consents consents_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consents_owner_select ON public.consents FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: consents consents_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consents_owner_update ON public.consents FOR UPDATE USING ((owner_id = public.app_current_owner_id())) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: consents consents_recipient_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY consents_recipient_select ON public.consents FOR SELECT USING ((((status)::text = 'active'::text) AND (expires_at > now()) AND ((metadata ->> 'kind'::text) = 'cross_clinic_share'::text) AND ((((granted_to -> 0) ->> 'organization_id'::text))::bigint = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: data_sharing_requests; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.data_sharing_requests ENABLE ROW LEVEL SECURITY;

--
-- Name: data_sharing_requests data_sharing_requests_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY data_sharing_requests_owner_select ON public.data_sharing_requests FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: data_sharing_requests data_sharing_requests_select_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY data_sharing_requests_select_isolation ON public.data_sharing_requests FOR SELECT USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (target_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: data_sharing_requests data_sharing_requests_write_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY data_sharing_requests_write_isolation ON public.data_sharing_requests USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: deworming; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.deworming ENABLE ROW LEVEL SECURITY;

--
-- Name: deworming deworming_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY deworming_org_isolation ON public.deworming USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: deworming deworming_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY deworming_owner_select ON public.deworming FOR SELECT USING (((deleted_at IS NULL) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: directory_claim_requests; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_claim_requests ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_claim_requests directory_claim_requests_platform_all; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_claim_requests_platform_all ON public.directory_claim_requests USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: directory_correction_requests; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_correction_requests ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_correction_requests directory_correction_requests_platform_all; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_correction_requests_platform_all ON public.directory_correction_requests USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: directory_listing_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_listing_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_listing_locales directory_listing_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_listing_locales_parent_isolation ON public.directory_listing_locales USING ((EXISTS ( SELECT 1
   FROM public.directory_listings p
  WHERE ((p.id = directory_listing_locales.directory_listing_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.directory_listings p
  WHERE ((p.id = directory_listing_locales.directory_listing_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: directory_listings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_listings ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_listings directory_listings_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_listings_org_isolation ON public.directory_listings USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: directory_profiles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.directory_profiles ENABLE ROW LEVEL SECURITY;

--
-- Name: directory_profiles directory_profiles_platform_all; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_profiles_platform_all ON public.directory_profiles USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: directory_profiles directory_profiles_public_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY directory_profiles_public_select ON public.directory_profiles FOR SELECT USING (((status)::text = ANY ((ARRAY['active'::character varying, 'claimed'::character varying])::text[])));


--
-- Name: document_shares; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.document_shares ENABLE ROW LEVEL SECURITY;

--
-- Name: document_shares document_shares_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY document_shares_org_isolation ON public.document_shares USING ((document_id IN ( SELECT documents.id
   FROM public.documents
  WHERE (documents.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))) WITH CHECK ((document_id IN ( SELECT documents.id
   FROM public.documents
  WHERE (documents.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))));


--
-- Name: documents; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.documents ENABLE ROW LEVEL SECURITY;

--
-- Name: documents documents_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY documents_org_isolation ON public.documents USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: documents documents_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY documents_owner_select ON public.documents FOR SELECT USING (((deleted_at IS NULL) AND ((visibility)::text = 'owner'::text) AND ((status)::text = 'ready'::text) AND (owner_id = public.app_current_owner_id())));


--
-- Name: emergency_cases; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.emergency_cases ENABLE ROW LEVEL SECURITY;

--
-- Name: emergency_cases emergency_cases_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY emergency_cases_org_isolation ON public.emergency_cases USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (routed_to_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (routed_to_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: emergency_duty_shifts; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.emergency_duty_shifts ENABLE ROW LEVEL SECURITY;

--
-- Name: emergency_duty_shifts emergency_duty_shifts_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY emergency_duty_shifts_org_isolation ON public.emergency_duty_shifts USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: emergency_routing_log; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.emergency_routing_log ENABLE ROW LEVEL SECURITY;

--
-- Name: emergency_routing_log emergency_routing_log_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY emergency_routing_log_org_isolation ON public.emergency_routing_log USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: encounters; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.encounters ENABLE ROW LEVEL SECURITY;

--
-- Name: encounters encounters_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY encounters_org_isolation ON public.encounters USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: encounters encounters_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY encounters_owner_select ON public.encounters FOR SELECT USING (((owner_id = public.app_current_owner_id()) AND (deleted_at IS NULL)));


--
-- Name: farm_herds; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.farm_herds ENABLE ROW LEVEL SECURITY;

--
-- Name: farm_herds farm_herds_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY farm_herds_org_isolation ON public.farm_herds USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: farm_herds farm_herds_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY farm_herds_owner_select ON public.farm_herds FOR SELECT USING (((deleted_at IS NULL) AND (farm_id IN ( SELECT f.id
   FROM public.farms f
  WHERE ((f.owner_id = public.app_current_owner_id()) AND (f.deleted_at IS NULL))))));


--
-- Name: farms; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.farms ENABLE ROW LEVEL SECURITY;

--
-- Name: farms farms_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY farms_org_isolation ON public.farms USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: farms farms_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY farms_owner_select ON public.farms FOR SELECT USING (((owner_id = public.app_current_owner_id()) AND (deleted_at IS NULL)));


--
-- Name: fiscal_item_codes; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.fiscal_item_codes ENABLE ROW LEVEL SECURITY;

--
-- Name: fiscal_item_codes fiscal_item_codes_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY fiscal_item_codes_org_isolation ON public.fiscal_item_codes USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: fiscal_outbox; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.fiscal_outbox ENABLE ROW LEVEL SECURITY;

--
-- Name: fiscal_outbox fiscal_outbox_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY fiscal_outbox_org_isolation ON public.fiscal_outbox USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: fiscal_receipts; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.fiscal_receipts ENABLE ROW LEVEL SECURITY;

--
-- Name: fiscal_receipts fiscal_receipts_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY fiscal_receipts_org_isolation ON public.fiscal_receipts USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: fiscal_settings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.fiscal_settings ENABLE ROW LEVEL SECURITY;

--
-- Name: fiscal_settings fiscal_settings_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY fiscal_settings_org_isolation ON public.fiscal_settings USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: fiscalization_log; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.fiscalization_log ENABLE ROW LEVEL SECURITY;

--
-- Name: fiscalization_log fiscalization_log_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY fiscalization_log_org_isolation ON public.fiscalization_log USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: herd_animals; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.herd_animals ENABLE ROW LEVEL SECURITY;

--
-- Name: herd_animals herd_animals_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY herd_animals_org_isolation ON public.herd_animals USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: herd_animals herd_animals_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY herd_animals_owner_select ON public.herd_animals FOR SELECT USING (((deleted_at IS NULL) AND (farm_id IN ( SELECT f.id
   FROM public.farms f
  WHERE ((f.owner_id = public.app_current_owner_id()) AND (f.deleted_at IS NULL))))));


--
-- Name: herd_health_events; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.herd_health_events ENABLE ROW LEVEL SECURITY;

--
-- Name: herd_health_events herd_health_events_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY herd_health_events_org_isolation ON public.herd_health_events USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: herd_health_events herd_health_events_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY herd_health_events_owner_select ON public.herd_health_events FOR SELECT USING (((deleted_at IS NULL) AND owner_visible AND (farm_id IN ( SELECT f.id
   FROM public.farms f
  WHERE ((f.owner_id = public.app_current_owner_id()) AND (f.deleted_at IS NULL))))));


--
-- Name: hospitalization_records; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.hospitalization_records ENABLE ROW LEVEL SECURITY;

--
-- Name: hospitalization_records hospitalization_records_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY hospitalization_records_org_isolation ON public.hospitalization_records USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: inventory_batches; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.inventory_batches ENABLE ROW LEVEL SECURITY;

--
-- Name: inventory_batches inventory_batches_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY inventory_batches_org_isolation ON public.inventory_batches USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: inventory_items; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.inventory_items ENABLE ROW LEVEL SECURITY;

--
-- Name: inventory_items inventory_items_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY inventory_items_org_isolation ON public.inventory_items USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: inventory_movements; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.inventory_movements ENABLE ROW LEVEL SECURITY;

--
-- Name: inventory_movements inventory_movements_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY inventory_movements_org_isolation ON public.inventory_movements USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: inventory_suppliers; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.inventory_suppliers ENABLE ROW LEVEL SECURITY;

--
-- Name: inventory_suppliers inventory_suppliers_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY inventory_suppliers_org_isolation ON public.inventory_suppliers USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: invoices; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.invoices ENABLE ROW LEVEL SECURITY;

--
-- Name: invoices invoices_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY invoices_org_isolation ON public.invoices USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: lab_results; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.lab_results ENABLE ROW LEVEL SECURITY;

--
-- Name: lab_results lab_results_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lab_results_org_isolation ON public.lab_results USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: lab_results lab_results_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lab_results_owner_select ON public.lab_results FOR SELECT USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids)));


--
-- Name: lab_samples; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.lab_samples ENABLE ROW LEVEL SECURITY;

--
-- Name: lab_samples lab_samples_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lab_samples_org_isolation ON public.lab_samples USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: lab_samples lab_samples_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lab_samples_owner_select ON public.lab_samples FOR SELECT USING (((deleted_at IS NULL) AND released_to_owner AND (owner_id = public.app_current_owner_id())));


--
-- Name: lost_pet_reports; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.lost_pet_reports ENABLE ROW LEVEL SECURITY;

--
-- Name: lost_pet_reports lost_pet_reports_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lost_pet_reports_org_isolation ON public.lost_pet_reports USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: lost_pet_reports lost_pet_reports_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lost_pet_reports_owner_insert ON public.lost_pet_reports FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: lost_pet_reports lost_pet_reports_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lost_pet_reports_owner_select ON public.lost_pet_reports FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: lost_pet_reports lost_pet_reports_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY lost_pet_reports_owner_update ON public.lost_pet_reports FOR UPDATE USING ((owner_id = public.app_current_owner_id())) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id()) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: marketing_consents; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.marketing_consents ENABLE ROW LEVEL SECURITY;

--
-- Name: marketing_consents marketing_consents_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketing_consents_org_isolation ON public.marketing_consents USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: marketing_consents marketing_consents_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketing_consents_owner_insert ON public.marketing_consents FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: marketing_consents marketing_consents_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketing_consents_owner_select ON public.marketing_consents FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: marketing_consents marketing_consents_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketing_consents_owner_update ON public.marketing_consents FOR UPDATE USING ((owner_id = public.app_current_owner_id())) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: marketplace_item_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.marketplace_item_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: marketplace_item_locales marketplace_item_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketplace_item_locales_parent_isolation ON public.marketplace_item_locales USING ((EXISTS ( SELECT 1
   FROM public.marketplace_items p
  WHERE ((p.id = marketplace_item_locales.marketplace_item_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.marketplace_items p
  WHERE ((p.id = marketplace_item_locales.marketplace_item_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: marketplace_items; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.marketplace_items ENABLE ROW LEVEL SECURITY;

--
-- Name: marketplace_items marketplace_items_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY marketplace_items_org_isolation ON public.marketplace_items USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: medications; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.medications ENABLE ROW LEVEL SECURITY;

--
-- Name: medications medications_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY medications_org_isolation ON public.medications USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: medications medications_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY medications_owner_select ON public.medications FOR SELECT USING (((deleted_at IS NULL) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: memberships; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.memberships ENABLE ROW LEVEL SECURITY;

--
-- Name: memberships memberships_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY memberships_org_isolation ON public.memberships USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: notification_templates; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.notification_templates ENABLE ROW LEVEL SECURITY;

--
-- Name: notification_templates notification_templates_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY notification_templates_select ON public.notification_templates FOR SELECT USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (organization_id IS NULL)));


--
-- Name: notification_templates notification_templates_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY notification_templates_write ON public.notification_templates USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: notifications; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.notifications ENABLE ROW LEVEL SECURITY;

--
-- Name: notifications notifications_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY notifications_org_isolation ON public.notifications USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: notifications notifications_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY notifications_owner_select ON public.notifications FOR SELECT USING ((((notifiable_type)::text = 'App\Models\Owner'::text) AND (notifiable_id = public.app_current_owner_id())));


--
-- Name: notifications notifications_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY notifications_owner_update ON public.notifications FOR UPDATE USING ((((notifiable_type)::text = 'App\Models\Owner'::text) AND (notifiable_id = public.app_current_owner_id()))) WITH CHECK ((((notifiable_type)::text = 'App\Models\Owner'::text) AND (notifiable_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: organization_channel_settings; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.organization_channel_settings ENABLE ROW LEVEL SECURITY;

--
-- Name: organization_channel_settings organization_channel_settings_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY organization_channel_settings_org_isolation ON public.organization_channel_settings USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: organization_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.organization_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: organization_locales organization_locales_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY organization_locales_org_isolation ON public.organization_locales USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: organizations; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.organizations ENABLE ROW LEVEL SECURITY;

--
-- Name: organizations organizations_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY organizations_owner_select ON public.organizations FOR SELECT USING (((id = public.app_current_owner_org_id()) OR (id IN ( SELECT d.target_organization_id
   FROM public.data_sharing_requests d
  WHERE (d.owner_id = public.app_current_owner_id())))));


--
-- Name: organizations organizations_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY organizations_select ON public.organizations FOR SELECT USING (((id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (id IN ( SELECT uo.organization_id
   FROM public.user_organizations uo
  WHERE (uo.user_id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint))) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: organizations organizations_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY organizations_write ON public.organizations USING (((id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text))) WITH CHECK (((id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: outbox_events; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.outbox_events ENABLE ROW LEVEL SECURITY;

--
-- Name: outbox_events outbox_events_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY outbox_events_org_isolation ON public.outbox_events USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR ((organization_id IS NULL) AND (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text) IS NULL)))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR ((organization_id IS NULL) AND (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text) IS NULL))));


--
-- Name: owner_animal; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_animal ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_animal owner_animal_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_animal_isolation ON public.owner_animal USING ((owner_id IN ( SELECT owners.id
   FROM public.owners
  WHERE (owners.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))) WITH CHECK ((owner_id IN ( SELECT owners.id
   FROM public.owners
  WHERE (owners.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))));


--
-- Name: owner_animal owner_animal_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_animal_owner_select ON public.owner_animal FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owner_channel_link_tokens; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_channel_link_tokens ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_channel_link_tokens owner_channel_link_tokens_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_channel_link_tokens_org_isolation ON public.owner_channel_link_tokens USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_channel_links; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_channel_links ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_channel_links owner_channel_links_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_channel_links_org_isolation ON public.owner_channel_links USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_devices; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_devices ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_devices owner_devices_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_devices_org_isolation ON public.owner_devices USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_devices owner_devices_owner_delete; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_devices_owner_delete ON public.owner_devices FOR DELETE USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owner_devices owner_devices_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_devices_owner_insert ON public.owner_devices FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: owner_devices owner_devices_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_devices_owner_select ON public.owner_devices FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owner_devices owner_devices_owner_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_devices_owner_update ON public.owner_devices FOR UPDATE USING ((owner_id = public.app_current_owner_id())) WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: owner_favorites; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_favorites ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_favorites owner_favorites_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_favorites_org_isolation ON public.owner_favorites USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_favorites owner_favorites_owner_delete; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_favorites_owner_delete ON public.owner_favorites FOR DELETE USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owner_favorites owner_favorites_owner_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_favorites_owner_insert ON public.owner_favorites FOR INSERT WITH CHECK (((owner_id = public.app_current_owner_id()) AND (organization_id = public.app_current_owner_org_id())));


--
-- Name: owner_favorites owner_favorites_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_favorites_owner_select ON public.owner_favorites FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owner_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_locales owner_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_locales_parent_isolation ON public.owner_locales USING ((EXISTS ( SELECT 1
   FROM public.owners p
  WHERE ((p.id = owner_locales.owner_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.owners p
  WHERE ((p.id = owner_locales.owner_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: owner_package_redemptions; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_package_redemptions ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_package_redemptions owner_package_redemptions_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_package_redemptions_org_isolation ON public.owner_package_redemptions USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_package_redemptions owner_package_redemptions_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_package_redemptions_owner_select ON public.owner_package_redemptions FOR SELECT USING ((owner_package_id IN ( SELECT op.id
   FROM public.owner_packages op
  WHERE (op.owner_id = public.app_current_owner_id()))));


--
-- Name: owner_packages; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owner_packages ENABLE ROW LEVEL SECURITY;

--
-- Name: owner_packages owner_packages_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_packages_org_isolation ON public.owner_packages USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owner_packages owner_packages_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owner_packages_owner_select ON public.owner_packages FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: owners; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.owners ENABLE ROW LEVEL SECURITY;

--
-- Name: owners owners_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owners_org_isolation ON public.owners USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: owners owners_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY owners_owner_select ON public.owners FOR SELECT USING (((id = public.app_current_owner_id()) AND (deleted_at IS NULL)));


--
-- Name: payments; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.payments ENABLE ROW LEVEL SECURITY;

--
-- Name: payments payments_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY payments_org_isolation ON public.payments USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: practitioner_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.practitioner_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: practitioner_locales practitioner_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY practitioner_locales_parent_isolation ON public.practitioner_locales USING ((EXISTS ( SELECT 1
   FROM public.practitioners p
  WHERE ((p.id = practitioner_locales.practitioner_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.practitioners p
  WHERE ((p.id = practitioner_locales.practitioner_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: practitioners; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.practitioners ENABLE ROW LEVEL SECURITY;

--
-- Name: practitioners practitioners_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY practitioners_org_isolation ON public.practitioners USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: practitioners practitioners_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY practitioners_owner_select ON public.practitioners FOR SELECT USING ((id IN ( SELECT e.practitioner_id
   FROM public.encounters e
  WHERE ((e.owner_id = public.app_current_owner_id()) AND (e.practitioner_id IS NOT NULL))
UNION
 SELECT ap.practitioner_id
   FROM public.appointments ap
  WHERE ((ap.owner_id = public.app_current_owner_id()) AND (ap.practitioner_id IS NOT NULL)))));


--
-- Name: promo_banners; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.promo_banners ENABLE ROW LEVEL SECURITY;

--
-- Name: promo_banners promo_banners_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY promo_banners_org_isolation ON public.promo_banners USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: promo_banners promo_banners_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY promo_banners_owner_select ON public.promo_banners FOR SELECT USING (((organization_id = public.app_current_owner_org_id()) AND is_active AND ((starts_at IS NULL) OR (starts_at <= now())) AND ((ends_at IS NULL) OR (ends_at > now()))));


--
-- Name: recurrence_rules; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.recurrence_rules ENABLE ROW LEVEL SECURITY;

--
-- Name: recurrence_rules recurrence_rules_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY recurrence_rules_org_isolation ON public.recurrence_rules USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: reproductive_events; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.reproductive_events ENABLE ROW LEVEL SECURITY;

--
-- Name: reproductive_events reproductive_events_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY reproductive_events_org_isolation ON public.reproductive_events USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: reproductive_events reproductive_events_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY reproductive_events_owner_select ON public.reproductive_events FOR SELECT USING (((deleted_at IS NULL) AND owner_visible AND (farm_id IN ( SELECT f.id
   FROM public.farms f
  WHERE ((f.owner_id = public.app_current_owner_id()) AND (f.deleted_at IS NULL))))));


--
-- Name: review_helpful_votes; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.review_helpful_votes ENABLE ROW LEVEL SECURITY;

--
-- Name: review_helpful_votes review_helpful_votes_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY review_helpful_votes_org_isolation ON public.review_helpful_votes USING ((EXISTS ( SELECT 1
   FROM public.reviews r
  WHERE ((r.id = review_helpful_votes.review_id) AND (r.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.reviews r
  WHERE ((r.id = review_helpful_votes.review_id) AND (r.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: reviews; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.reviews ENABLE ROW LEVEL SECURITY;

--
-- Name: reviews reviews_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY reviews_org_isolation ON public.reviews USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: roles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.roles ENABLE ROW LEVEL SECURITY;

--
-- Name: roles roles_global_read; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY roles_global_read ON public.roles FOR SELECT USING (true);


--
-- Name: roles roles_platform_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY roles_platform_write ON public.roles USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: room_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.room_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: room_locales room_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY room_locales_parent_isolation ON public.room_locales USING ((EXISTS ( SELECT 1
   FROM public.rooms p
  WHERE ((p.id = room_locales.room_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.rooms p
  WHERE ((p.id = room_locales.room_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: rooms; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.rooms ENABLE ROW LEVEL SECURITY;

--
-- Name: rooms rooms_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY rooms_org_isolation ON public.rooms USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: schedules; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.schedules ENABLE ROW LEVEL SECURITY;

--
-- Name: schedules schedules_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY schedules_org_isolation ON public.schedules USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: service_locales; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.service_locales ENABLE ROW LEVEL SECURITY;

--
-- Name: service_locales service_locales_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY service_locales_parent_isolation ON public.service_locales USING ((EXISTS ( SELECT 1
   FROM public.services p
  WHERE ((p.id = service_locales.service_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.services p
  WHERE ((p.id = service_locales.service_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: service_packages; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.service_packages ENABLE ROW LEVEL SECURITY;

--
-- Name: service_packages service_packages_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY service_packages_org_isolation ON public.service_packages USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: service_pricing; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.service_pricing ENABLE ROW LEVEL SECURITY;

--
-- Name: service_pricing service_pricing_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY service_pricing_org_isolation ON public.service_pricing USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: service_resources; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.service_resources ENABLE ROW LEVEL SECURITY;

--
-- Name: service_resources service_resources_parent_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY service_resources_parent_isolation ON public.service_resources USING ((EXISTS ( SELECT 1
   FROM public.services p
  WHERE ((p.id = service_resources.service_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))) WITH CHECK ((EXISTS ( SELECT 1
   FROM public.services p
  WHERE ((p.id = service_resources.service_id) AND (p.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))));


--
-- Name: services; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.services ENABLE ROW LEVEL SECURITY;

--
-- Name: services services_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY services_org_isolation ON public.services USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: services services_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY services_owner_select ON public.services FOR SELECT USING ((id IN ( SELECT ap.service_id
   FROM public.appointments ap
  WHERE (ap.owner_id = public.app_current_owner_id()))));


--
-- Name: species; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.species ENABLE ROW LEVEL SECURITY;

--
-- Name: species species_global_read; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY species_global_read ON public.species FOR SELECT USING (true);


--
-- Name: species species_platform_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY species_platform_write ON public.species USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: stock_transfers; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.stock_transfers ENABLE ROW LEVEL SECURITY;

--
-- Name: stock_transfers stock_transfers_party_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY stock_transfers_party_select ON public.stock_transfers FOR SELECT USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (receiver_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: stock_transfers stock_transfers_party_update; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY stock_transfers_party_update ON public.stock_transfers FOR UPDATE USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (receiver_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (receiver_organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)));


--
-- Name: stock_transfers stock_transfers_sender_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY stock_transfers_sender_insert ON public.stock_transfers FOR INSERT WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: subscription_payments; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.subscription_payments ENABLE ROW LEVEL SECURITY;

--
-- Name: subscription_payments subscription_payments_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY subscription_payments_org_isolation ON public.subscription_payments USING (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (current_setting('app.is_platform_admin'::text, true) = 'on'::text))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (current_setting('app.is_platform_admin'::text, true) = 'on'::text)));


--
-- Name: surgery_records; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.surgery_records ENABLE ROW LEVEL SECURITY;

--
-- Name: surgery_records surgery_records_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY surgery_records_org_isolation ON public.surgery_records USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: user_organizations; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.user_organizations ENABLE ROW LEVEL SECURITY;

--
-- Name: user_organizations user_organizations_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY user_organizations_isolation ON public.user_organizations USING (((user_id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint) OR (organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: user_roles; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.user_roles ENABLE ROW LEVEL SECURITY;

--
-- Name: user_roles user_roles_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY user_roles_isolation ON public.user_roles USING (((user_id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint) OR (organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text))) WITH CHECK (((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: users; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;

--
-- Name: users users_insert; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY users_insert ON public.users FOR INSERT WITH CHECK ((((NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint IS NOT NULL) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)));


--
-- Name: users users_modify; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY users_modify ON public.users FOR UPDATE USING (((id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text) OR (EXISTS ( SELECT 1
   FROM public.user_organizations uo
  WHERE ((uo.user_id = users.id) AND (uo.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)))))) WITH CHECK (((id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text) OR (EXISTS ( SELECT 1
   FROM public.user_organizations uo
  WHERE ((uo.user_id = users.id) AND (uo.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))));


--
-- Name: users users_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY users_select ON public.users FOR SELECT USING (((id = (NULLIF(current_setting('app.current_user_id'::text, true), ''::text))::bigint) OR (COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text) OR (EXISTS ( SELECT 1
   FROM public.user_organizations uo
  WHERE ((uo.user_id = users.id) AND (uo.organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint))))));


--
-- Name: vaccination_certificates; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.vaccination_certificates ENABLE ROW LEVEL SECURITY;

--
-- Name: vaccination_certificates vaccination_certificates_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccination_certificates_org_isolation ON public.vaccination_certificates USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: vaccination_certificates vaccination_certificates_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccination_certificates_owner_select ON public.vaccination_certificates FOR SELECT USING ((owner_id = public.app_current_owner_id()));


--
-- Name: vaccination_reminders; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.vaccination_reminders ENABLE ROW LEVEL SECURITY;

--
-- Name: vaccination_reminders vaccination_reminders_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccination_reminders_org_isolation ON public.vaccination_reminders USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: vaccinations; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.vaccinations ENABLE ROW LEVEL SECURITY;

--
-- Name: vaccinations vaccinations_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccinations_org_isolation ON public.vaccinations USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: vaccinations vaccinations_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccinations_owner_select ON public.vaccinations FOR SELECT USING (((deleted_at IS NULL) AND (animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids))));


--
-- Name: vaccines; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.vaccines ENABLE ROW LEVEL SECURITY;

--
-- Name: vaccines vaccines_global_read; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccines_global_read ON public.vaccines FOR SELECT USING (true);


--
-- Name: vaccines vaccines_platform_write; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vaccines_platform_write ON public.vaccines USING ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text)) WITH CHECK ((COALESCE(current_setting('app.is_platform_admin'::text, true), ''::text) = 'on'::text));


--
-- Name: vital_signs; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.vital_signs ENABLE ROW LEVEL SECURITY;

--
-- Name: vital_signs vital_signs_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vital_signs_org_isolation ON public.vital_signs USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: vital_signs vital_signs_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY vital_signs_owner_select ON public.vital_signs FOR SELECT USING ((animal_id IN ( SELECT public.app_current_owner_animal_ids() AS app_current_owner_animal_ids)));


--
-- Name: waitlist; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.waitlist ENABLE ROW LEVEL SECURITY;

--
-- Name: waitlist waitlist_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY waitlist_org_isolation ON public.waitlist USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: warehouses; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.warehouses ENABLE ROW LEVEL SECURITY;

--
-- Name: warehouses warehouses_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY warehouses_org_isolation ON public.warehouses USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: withdrawal_confirmations; Type: ROW SECURITY; Schema: public; Owner: -
--

ALTER TABLE public.withdrawal_confirmations ENABLE ROW LEVEL SECURITY;

--
-- Name: withdrawal_confirmations withdrawal_confirmations_org_isolation; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY withdrawal_confirmations_org_isolation ON public.withdrawal_confirmations USING ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint)) WITH CHECK ((organization_id = (NULLIF(current_setting('app.current_organization_id'::text, true), ''::text))::bigint));


--
-- Name: withdrawal_confirmations withdrawal_confirmations_owner_select; Type: POLICY; Schema: public; Owner: -
--

CREATE POLICY withdrawal_confirmations_owner_select ON public.withdrawal_confirmations FOR SELECT USING ((farm_id IN ( SELECT f.id
   FROM public.farms f
  WHERE ((f.owner_id = public.app_current_owner_id()) AND (f.deleted_at IS NULL)))));


--
-- PostgreSQL database dump complete
--


