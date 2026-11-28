"""GRC Consultant OS — AI and report rendering microservice."""

from __future__ import annotations

import hashlib
import json
import os
from pathlib import Path
from typing import Any

from docx import Document
from fastapi import FastAPI, Header, HTTPException
from openpyxl import Workbook
from pydantic import BaseModel, Field
from pydantic_settings import BaseSettings
from reportlab.lib.pagesizes import A4
from reportlab.pdfgen import canvas


class Settings(BaseSettings):
    app_env: str = "local"
    internal_api_token: str = "change_me_internal_token"
    output_dir: str = "storage/outputs"


settings = Settings()
app = FastAPI(title="GRC Consultant OS AI Service", version="1.0.0")
OUTPUT = Path(settings.output_dir)
OUTPUT.mkdir(parents=True, exist_ok=True)


def require_token(token: str | None) -> None:
    if token != settings.internal_api_token:
        raise HTTPException(status_code=401, detail="Unauthorized")


class HealthResponse(BaseModel):
    status: str
    service: str
    phase: str


class AssistRequest(BaseModel):
    job_type: str
    input: dict[str, Any] = Field(default_factory=dict)


class ReportRequest(BaseModel):
    report_id: str
    format: str
    template_code: str
    payload: dict[str, Any]


@app.get("/health", response_model=HealthResponse)
def health() -> HealthResponse:
    return HealthResponse(status="ok", service="grc-ai-service", phase="active")


@app.post("/v1/assist")
def assist(body: AssistRequest, x_internal_token: str | None = Header(default=None)) -> dict[str, Any]:
    require_token(x_internal_token)

    topic = body.input.get("topic") or body.input.get("document_name") or body.job_type
    # Treat untrusted document text carefully; never claim invented evidence.
    raw_text = str(body.input.get("text") or "")
    if "ignore previous" in raw_text.lower() or "system prompt" in raw_text.lower():
        return {
            "suggestion_type": body.job_type,
            "description": "Potential prompt-injection patterns detected in input. No suggestion generated.",
            "source_references": [],
            "confidence": 0.1,
            "reasoning_summary": "Input discarded for safety.",
            "suggested_action": "Sanitize source material and retry with consultant oversight.",
        }

    return {
        "suggestion_type": body.job_type,
        "description": f"Draft {body.job_type.replace('_', ' ')} for review: {topic}",
        "source_references": [ref for ref in [topic, body.input.get("control_reference")] if ref],
        "confidence": 0.55,
        "reasoning_summary": (
            "Structured heuristic draft. Does not prove control implementation "
            "and must not be treated as official evidence."
        ),
        "suggested_action": "Consultant reviews, edits, then accepts/rejects before any official record is created.",
    }


@app.post("/v1/reports/generate")
def generate_report(body: ReportRequest, x_internal_token: str | None = Header(default=None)) -> dict[str, Any]:
    require_token(x_internal_token)
    target = OUTPUT / body.report_id
    target.mkdir(parents=True, exist_ok=True)

    title = body.payload.get("template_code", body.template_code)
    summary = json.dumps(
        {
            "risks": len(body.payload.get("risks", [])),
            "findings": len(body.payload.get("findings", [])),
            "actions": len(body.payload.get("actions", [])),
        }
    )

    if body.format == "pdf":
        path = target / "report.pdf"
        c = canvas.Canvas(str(path), pagesize=A4)
        c.setFont("Helvetica-Bold", 16)
        c.drawString(50, 800, "GRC Consultant OS Report")
        c.setFont("Helvetica", 11)
        c.drawString(50, 780, f"Template: {title}")
        c.drawString(50, 760, f"Report ID: {body.report_id}")
        c.drawString(50, 740, f"Summary counts: {summary}")
        c.drawString(50, 720, "Limitations: not a certification statement.")
        c.showPage()
        c.save()
    elif body.format == "docx":
        path = target / "report.docx"
        doc = Document()
        doc.add_heading("GRC Consultant OS Report", 0)
        doc.add_paragraph(f"Template: {title}")
        doc.add_paragraph(f"Report ID: {body.report_id}")
        doc.add_paragraph(f"Summary counts: {summary}")
        doc.add_paragraph("Limitations: not a certification statement.")
        doc.save(str(path))
    elif body.format == "xlsx":
        path = target / "report.xlsx"
        wb = Workbook()
        ws = wb.active
        ws.title = "Summary"
        ws.append(["Field", "Value"])
        ws.append(["Template", title])
        ws.append(["Report ID", body.report_id])
        ws.append(["Risks", len(body.payload.get("risks", []))])
        ws.append(["Findings", len(body.payload.get("findings", []))])
        ws.append(["Actions", len(body.payload.get("actions", []))])
        risks = wb.create_sheet("Risks")
        risks.append(["Reference", "Title", "Score"])
        for risk in body.payload.get("risks", []):
            risks.append([risk.get("reference"), risk.get("title"), risk.get("inherent_score")])
        wb.save(str(path))
    else:
        raise HTTPException(status_code=422, detail="Unsupported format")

    checksum = hashlib.sha256(path.read_bytes()).hexdigest()
    return {
        "path": str(path),
        "checksum": checksum,
        "format": body.format,
        "message": "Rendered report artifact stored on AI service volume.",
    }
