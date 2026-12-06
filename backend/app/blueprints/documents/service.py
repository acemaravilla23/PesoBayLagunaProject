import os
import subprocess
import tempfile
from typing import Dict

from flask import current_app

try:
    from docx2pdf import convert as docx2pdf_convert
except Exception:
    docx2pdf_convert = None

try:
    import pythoncom  # preferred COM init for pywin32/win32com used by docx2pdf
except Exception:
    pythoncom = None

try:
    from docxtpl import DocxTemplate
except Exception:
    DocxTemplate = None


class DocumentRenderError(Exception):
    pass


def _clean_str(v: object) -> str:
    s = str(v or "").strip()
    if s.lower() in ("none", "null"):
        return ""
    return s

def _get_templates_dir() -> str:
    base = current_app.config.get("TEMPLATES_DIR")
    return os.path.abspath(base)


def _safe_template_path(template_name: str) -> str:
    if not template_name.lower().endswith(".docx"):
        raise DocumentRenderError("Template must be a .docx file")
    if os.path.sep in template_name or template_name.startswith(".."):
        raise DocumentRenderError("Invalid template name")

    templates_dir = _get_templates_dir()
    template_path = os.path.abspath(os.path.join(templates_dir, template_name))
    if not template_path.startswith(templates_dir):
        raise DocumentRenderError("Template path traversal detected")
    if not os.path.isfile(template_path):
        raise DocumentRenderError("Template file not found")
    return template_path


def _normalize_application_data(data: Dict, template_name: str) -> Dict:
    """
    Accepts nested applicant data (e.g., personal/contact/family/education/other)
    and produces commonly used flat placeholders for Word templates.

    Keeps the original nested structure while adding computed top-level fields like
    full_name and address so templates can use either {{ personal.firstName }} or
    {{ full_name }} depending on design.
    """
    if not isinstance(data, dict):
        return data or {}

    template_lc = (template_name or "").lower()

    personal = (data.get("personal") or {}) if isinstance(data.get("personal"), dict) else {}
    contact = (data.get("contact") or {}) if isinstance(data.get("contact"), dict) else {}
    family = (data.get("family") or {}) if isinstance(data.get("family"), dict) else {}
    education = (data.get("education") or {}) if isinstance(data.get("education"), dict) else {}
    other = (data.get("other") or {}) if isinstance(data.get("other"), dict) else {}

    # Personal name fields
    first = _clean_str(personal.get("firstName", ""))
    middle = _clean_str(personal.get("middleName", ""))
    last = _clean_str(personal.get("lastName", ""))
    suffix = _clean_str(personal.get("suffix", ""))
    middle_initial = (middle[:1] + ".") if middle else ""
    name_parts = [p for p in [first, middle_initial, last, suffix] if p]
    full_name = " ".join(name_parts)

    # Address line
    addr_base = str(contact.get("address", "")).strip()
    barangay = str(contact.get("barangay", "")).strip()
    municipality = str(contact.get("municipality", "")).strip()
    province = str(contact.get("province", "")).strip()
    postal = str(contact.get("postalCode", "")).strip()

    segments = []
    if addr_base:
        segments.append(addr_base)
    if barangay:
        segments.append(f"Brgy. {barangay}")
    if municipality:
        segments.append(municipality)
    if province:
        segments.append(province)
    if postal:
        segments.append(postal)
    address_line = " ".join([seg for seg in segments if seg])
    present_address = address_line
    permanent_address = present_address  # same as present per spec

    # Family names
    mother_first = _clean_str(family.get("motherFirstName", ""))
    mother_middle = _clean_str(family.get("motherMiddleName", ""))
    mother_last = _clean_str(family.get("motherLastName", ""))
    mother_suffix = _clean_str(family.get("motherSuffix", ""))
    mother_name_parts = [p for p in [mother_first, mother_middle, mother_last, mother_suffix] if p]
    mother_full_name = " ".join(mother_name_parts)

    father_first = _clean_str(family.get("fatherFirstName", ""))
    father_middle = _clean_str(family.get("fatherMiddleName", ""))
    father_last = _clean_str(family.get("fatherLastName", ""))
    father_suffix = _clean_str(family.get("fatherSuffix", ""))
    father_name_parts = [p for p in [father_first, father_middle, father_last, father_suffix] if p]
    father_full_name = " ".join(father_name_parts)

    # Format birthdate mm/dd/yyyy if provided as yyyy-mm-dd
    raw_birthdate = str(personal.get("birthdate", "")).strip()
    birthdate_mmddyyyy = raw_birthdate
    age_years = ""
    try:
        if raw_birthdate and "-" in raw_birthdate:
            y, m, d = raw_birthdate.split("-")
            birthdate_mmddyyyy = f"{m.zfill(2)}/{d.zfill(2)}/{y}"
            try:
                from datetime import date
                by, bm, bd = int(y), int(m), int(d)
                today = date.today()
                age = today.year - by - ((today.month, today.day) < (bm, bd))
                age_years = str(max(age, 0))
            except Exception:
                age_years = ""
    except Exception:
        pass

    # Optional fields that may or may not exist
    birthplace = _clean_str(personal.get("birthplace", data.get("birthplace", "")))
    citizenship = _clean_str(personal.get("citizenship", data.get("citizenship", "")))

    # Compose composite placeholders
    gsis_beneficiary = " - ".join([p for p in [_clean_str(family.get("gsisName", "")), _clean_str(family.get("gsisRelationship", ""))] if p])
    socmed_handle = _clean_str(other.get("socmed", data.get("socmed", "")))
    socmed_name = _clean_str(other.get("socialMedia", data.get("socmed_name", "")))
    socmed = " - ".join([p for p in [socmed_name, socmed_handle] if p])
    father_name_with_contact = " - ".join([p for p in [father_full_name, str(family.get("fatherContact", "")).strip()] if p])
    mother_name_with_contact = " - ".join([p for p in [mother_full_name, str(family.get("motherContact", "")).strip()] if p])

    # Education blocks
    elementary = (education.get("elementary") or {})
    secondary = (education.get("secondary") or {})
    tertiary = (education.get("tertiary") or {})
    techvoc = (education.get("techvoc") or {})

    # Clean techvoc fields to avoid showing "None"
    techvoc_school = _clean_str(techvoc.get("school", ""))
    techvoc_degree = _clean_str(techvoc.get("degree", ""))
    techvoc_level = _clean_str(techvoc.get("yearLevel", ""))
    techvoc_date = _clean_str(techvoc.get("dateAttended", ""))

    normalized = {
        # Exact placeholders from template
        "firstname": (first + (f" {suffix}" if suffix else "")).strip(),
        "middlename": middle,
        "lastname": last,
        "gsis_beneficiary": gsis_beneficiary,
        "birthdate": birthdate_mmddyyyy,
        "age": age_years,
        "birthplace": birthplace,
        "citizenship": citizenship,
        "phone": _clean_str(contact.get("phone", "")),
        "email": _clean_str(contact.get("email", "")),
        "socmed": socmed,
        "present_address": present_address,
        "permanent_address": permanent_address,
        "father_name": father_name_with_contact,
        "father_occupation": str(family.get("fatherOccupation", "")),
        "mother_name": mother_name_with_contact,
        "mother_occupation": str(family.get("motherOccupation", "")),

        "elementary": str(elementary.get("school", "")),
        "elem_degree": str(elementary.get("degree", "")),
        "elem_lvl": str(elementary.get("yearLevel", "")),
        "elem_date": str(elementary.get("dateAttended", "")),

        "secondary": str(secondary.get("school", "")),
        "sec_degree": str(secondary.get("degree", "")),
        "sec_lvl": str(secondary.get("yearLevel", "")),
        "sec_date": str(secondary.get("dateAttended", "")),

        "tertiary": str(tertiary.get("school", "")),
        "tert_degree": str(tertiary.get("degree", "")),
        "tert_lvl": str(tertiary.get("yearLevel", "")),
        "tert_date": str(tertiary.get("dateAttended", "")),

        "techvoc": techvoc_school,
        "tv_degree": techvoc_degree,
        "tv_lvl": techvoc_level,
        "tv_date": techvoc_date,

        "skills": _clean_str(other.get("skills", "")),

        "full_name": full_name,
        "fullname": full_name,
        "FULLNAME": full_name,
        "sex": str(personal.get("sex", "")),
        "civil_status": str(personal.get("civilStatus", "")),
        "address": address_line or addr_base,
        "barangay": barangay,
        "brgy": barangay,
        "municipality": municipality,
        "province": province,
        "postal_code": postal,
        "gsis_name": str(family.get("gsisName", "")),
        "gsis_relationship": str(family.get("gsisRelationship", "")),
        "mother_name_plain": mother_full_name,
        "father_name_plain": father_full_name,
    }

    # Template-specific aliases/overrides
    # Certificate of Employment needs {{ fullname }} and {{ municipality }} as "<MUNICIPALITY> <PROVINCE>"
    if "certificate-of-employment" in template_lc:
        try:
            current_app.logger.info("Applying COE-specific normalization overrides")
        except Exception:
            pass
        coe_municipality = " ".join([seg for seg in [municipality, province] if seg])
        normalized["municipality"] = coe_municipality
        # Provide multiple aliases for the same name to avoid template mismatch
        normalized["fullname"] = full_name
        normalized["full_name"] = full_name
        normalized["FULLNAME"] = full_name

    # SPES Endorsement Renewal needs {{ date }}
    if "endorsement-renewal" in template_lc:
        try:
            from datetime import datetime
            now = datetime.now()
            # Format: January 01, 2025
            date_str = now.strftime("%B %d, %Y")
            normalized["date"] = date_str
            # Ensure brgy is uppercase if desired, or keep as is. The general caps logic below will uppercase it if it's a string.
        except Exception:
            pass

    # Rules and Undertaking: municipality should be "<MUNICIPALITY> <PROVINCE>"
    if "rules-and-undertaking" in template_lc:
        try:
            current_app.logger.info("Applying RULES-AND-UNDERTAKING-specific normalization overrides")
        except Exception:
            pass
        ru_municipality = " ".join([seg for seg in [municipality, province] if seg])
        normalized["municipality"] = ru_municipality

    # Enforce CAPS for all placeholders except email
    def _caps(v: object) -> object:
        if isinstance(v, str):
            return v.upper()
        return v

    normalized_caps = {}
    for k, v in normalized.items():
        if k == "email":
            normalized_caps[k] = v  # keep email as-is
        else:
            normalized_caps[k] = _caps(v)
    normalized = normalized_caps

    # Merge normalized fields with the original structure so templates can use either style
    try:
        current_app.logger.info(
            "normalized data keys: %s",
            sorted(list(normalized.keys())),
        )
    except Exception:
        pass

    merged = {**data}
    merged.update(normalized)
    return merged


def render_docx_to_pdf_bytes(template_name: str, data: Dict) -> bytes:
    if DocxTemplate is None:
        raise DocumentRenderError("docxtpl is not installed")

    template_path = _safe_template_path(template_name)
    try:
        current_app.logger.info(
            "document service: template=%s resolved_path=%s data_keys=%s",
            template_name,
            template_path,
            list((data or {}).keys()),
        )
    except Exception:
        pass

    with tempfile.TemporaryDirectory() as tmpdir:
        rendered_docx = os.path.join(tmpdir, "rendered.docx")
        output_pdf = os.path.join(tmpdir, "output.pdf")

        # Render DOCX with data
        try:
            doc = DocxTemplate(template_path)
            context = _normalize_application_data(data or {}, template_name)
            doc.render(context)
            doc.save(rendered_docx)
        except Exception as e:
            # Surface template rendering issues as a clean error for clients
            try:
                current_app.logger.error("template render failed: %s", e)
            except Exception:
                pass
            raise DocumentRenderError(f"Template render failed: {e}")

        # Prefer docx2pdf (requires Microsoft Word on Windows)
        docx2pdf_err = None
        try:
            if docx2pdf_convert is not None:
                # Ensure COM is initialized for Word automation (STA)
                co_initialized = False
                try:
                    if pythoncom is not None:
                        pythoncom.CoInitialize()
                        co_initialized = True
                except Exception as e:
                    # If pythoncom init fails, docx2pdf will likely raise the same error
                    docx2pdf_err = f"COM initialization failed: {e}"
                    try:
                        current_app.logger.warning("docx2pdf COM init failed: %s", e)
                    except Exception:
                        pass

                try:
                    docx2pdf_convert(rendered_docx, output_pdf)
                except Exception as e:
                    docx2pdf_err = f"docx2pdf error: {e}"
                    try:
                        current_app.logger.warning("docx2pdf conversion error: %s", e)
                    except Exception:
                        pass
                else:
                    if os.path.exists(output_pdf):
                        try:
                            current_app.logger.info("docx2pdf produced PDF successfully")
                        except Exception:
                            pass
                        with open(output_pdf, "rb") as f:
                            return f.read()
                    else:
                        docx2pdf_err = "docx2pdf ran but produced no output"
                        try:
                            current_app.logger.warning("docx2pdf produced no output")
                        except Exception:
                            pass
                finally:
                    if co_initialized and pythoncom is not None:
                        try:
                            pythoncom.CoUninitialize()
                        except Exception:
                            pass
            else:
                docx2pdf_err = "docx2pdf not available (Microsoft Word not installed?)"
                try:
                    current_app.logger.info("docx2pdf not available; will try LibreOffice fallback")
                except Exception:
                    pass
        except Exception as e:
            # Unexpected wrapper exception
            docx2pdf_err = f"docx2pdf wrapper failure: {e}"
            try:
                current_app.logger.error("docx2pdf wrapper failure: %s", e)
            except Exception:
                pass

        # LibreOffice fallback via soffice
        soffice_err = None
        try:
            soffice = _find_soffice()
            if soffice:
                try:
                    try:
                        current_app.logger.info("using LibreOffice at: %s", soffice)
                    except Exception:
                        pass
                    subprocess.run(
                        [
                            soffice,
                            "--headless",
                            "--convert-to",
                            "pdf",
                            "--outdir",
                            tmpdir,
                            rendered_docx,
                        ],
                        check=True,
                        stdout=subprocess.PIPE,
                        stderr=subprocess.PIPE,
                    )
                except Exception as e:
                    soffice_err = f"LibreOffice error: {e}"
                    try:
                        current_app.logger.warning("LibreOffice conversion error: %s", e)
                    except Exception:
                        pass
                else:
                    if os.path.exists(output_pdf):
                        try:
                            current_app.logger.info("LibreOffice produced PDF successfully")
                        except Exception:
                            pass
                        with open(output_pdf, "rb") as f:
                            return f.read()
                    else:
                        soffice_err = "LibreOffice ran but produced no output"
                        try:
                            current_app.logger.warning("LibreOffice produced no output")
                        except Exception:
                            pass
            else:
                soffice_err = "LibreOffice (soffice.exe) not found"
                try:
                    current_app.logger.info("LibreOffice not found; no fallback available")
                except Exception:
                    pass
        except Exception as e:
            soffice_err = f"LibreOffice wrapper failure: {e}"
            try:
                current_app.logger.error("LibreOffice wrapper failure: %s", e)
            except Exception:
                pass

        # If neither produced output, provide a helpful consolidated error
        details = []
        if docx2pdf_err:
            details.append(docx2pdf_err)
        if soffice_err:
            details.append(soffice_err)
        hint = "Install Microsoft Word for docx2pdf or install LibreOffice and ensure soffice.exe is on PATH."
        raise DocumentRenderError("PDF conversion failed. " + "; ".join(details) + f" Hint: {hint}")


def _find_soffice() -> str | None:
    # Common Windows install paths
    candidates = [
        r"C:\\Program Files\\LibreOffice\\program\\soffice.exe",
        r"C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe",
    ]
    env_paths = os.getenv("PATH", "").split(os.pathsep)
    for p in env_paths:
        cand = os.path.join(p, "soffice.exe")
        candidates.append(cand)
    for c in candidates:
        if os.path.isfile(c):
            return c
    return None




























