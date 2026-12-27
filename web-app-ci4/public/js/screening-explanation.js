const STUDENT_FEELING_EMOJIS = {
    okay: '😐',
    calm: '😌',
    happy: '😊',
    hopeful: '🙂',
    sad: '😔',
    angry: '😠',
    anxious: '😰',
    lonely: '🥺',
    overwhelmed: '😵',
    hurt: '🤕',
    numb: '😶',
    scared: '😨',
};

function parseStudentEmotions(raw) {
    const items = Array.isArray(raw)
        ? raw
        : (typeof raw === 'string' ? raw.split(',') : []);
    const seen = new Set();
    const list = [];
    items.forEach(item => {
        const label = String(item || '').replace(/\s+/g, ' ').trim();
        const key = label.toLowerCase();
        if (!label || seen.has(key)) return;
        seen.add(key);
        list.push({
            label,
            emoji: STUDENT_FEELING_EMOJIS[key] || '',
        });
    });
    return list;
}

function splitVentFollowUp(rawText) {
    const text = typeof rawText === 'string' ? rawText : '';
    const match = /\r?\n\r?\nAdditional context:\s*([\s\S]+)$/i.exec(text);
    if (!match) {
        return { mainText: text, followUpText: '' };
    }
    return {
        mainText: text.slice(0, match.index).trim(),
        followUpText: match[1].trim(),
    };
}

function cleanScreeningText(raw, finalRisk = '') {
    if (typeof raw !== 'string') return '';
    const riskUpper = String(finalRisk || '').toUpperCase();
    if (riskUpper === 'CRITICAL' && raw.includes('The PHP safety rules raised the final review priority after the initial analysis.')) {
        return 'A safety rule detected wording that raised the review priority to Critical. Review the full entry and confirm the context with the student.';
    }
    const hadCriticalHistory = /CRITICAL\s+ESCALATION:|Repeated\s+HIGH\s+distress\s+with\s+escalating\s+trajectory\.?/i.test(raw);
    const hadHighHistory = /HIGH\s+ESCALATION:|Persistent\s+MEDIUM\s+distress\s+with\s+repeated\s+high-risk\s+history\.?|Repeated\s+worsening\s+emotional\s+distress\s+over\s+14\s+days\.?/i.test(raw);

    let cleaned = raw
        // Strip internal bracket tags and intermediate ML boilerplate so counselors see one consistent explanation.
        .replace(/\[Predictive\s+Recurrence\s+Risk:\s*\d+%\]\s*/gi, '')
        .replace(/\[(?:Groq\s+)?Clinical\s+Escalation(?::\s*[^\]]+|\s*\([^)]*\))?\]\s*/gi, '')
        .replace(/\[(?:Groq\s+)?Context(?:ual)?\s+Clarification(?::\s*[^\]]+|\s*\([^)]*\))?\]\s*/gi, '')
        .replace(/\[(?:Groq\s+Clinical\s+Context|Clinical\s+Review|(?:Groq|Gemini)\s+Fallback)\]\s*/gi, '')
        .replace(/\b(?:CRITICAL|HIGH)\s+ESCALATION:\s*/gi, '')
        .replace(/Repeated\s+HIGH\s+distress\s+with\s+escalating\s+trajectory\.?\s*/gi, '')
        .replace(/Persistent\s+MEDIUM\s+distress\s+with\s+repeated\s+high-risk\s+history\.?\s*/gi, '')
        .replace(/Repeated\s+worsening\s+emotional\s+distress\s+over\s+14\s+days\.?\s*/gi, '')
        .replace(/\b(?:CRITICAL|HIGH|MEDIUM|LOW):\s*Strong negative sentiment\/distress from ML neural networks\.?\s*/gi, '')
        .replace(/\b(?:CRITICAL|HIGH|MEDIUM|LOW):\s*(?=Academic pressure|Emotional distress|Passive|Explicit)/gi, '')
        .replace(/\bHigh emotional intensity\.?\s*/gi, '')
        .replace(/\bModerate negative sentiment\.?\s*/gi, '')
        .replace(/\bAtypical sentiment pattern flagged by heuristics\.?\s*/gi, '')
        .replace(/\bNLP:\s*/gi, '')
        .replace(/\b(?:Deterministic safety floor retained|Safety safeguards retained the higher review priority)\.?\s*/gi, '')
        .replace(/\b(?:Groq|Gemini)(?:\s+AI)?\b/gi, 'automated context screening')
        .replace(/\s{2,}/g, ' ')
        .trim();

    if (hadCriticalHistory && riskUpper === 'CRITICAL' && !/^Elevated to CRITICAL/i.test(cleaned)) {
        cleaned = ('Elevated to CRITICAL due to repeated high-risk check-ins over the past 14 days. ' + cleaned).trim();
    } else if (hadHighHistory && riskUpper === 'HIGH' && !/^Elevated to HIGH/i.test(cleaned)) {
        cleaned = ('Elevated to HIGH due to worsening distress across recent check-ins over the past 14 days. ' + cleaned).trim();
    }

    if (!cleaned) return '';
    return cleaned.charAt(0).toUpperCase() + cleaned.slice(1);
}

function showScreeningExplanation(vent) {
    const modalContent = document.getElementById('modalContent');
    if (!modalContent) return;

    document.getElementById('modalFollowUpContext')?.remove();
    document.getElementById('modalStudentFeelings')?.remove();
    document.getElementById('modalQuestionnaires')?.remove();
    document.getElementById('modalGuardianHold')?.remove();
    document.getElementById('modalClarifications')?.remove();

    let anchor = modalContent;

    const { mainText, followUpText } = splitVentFollowUp(vent.raw_text);
    modalContent.textContent = mainText || vent.raw_text || '';

    const followUpSection = document.createElement('section');
    followUpSection.id = 'modalFollowUpContext';
    followUpSection.className = 'mt-4 border border-[#E5D49E] border-l-4 border-l-[#D9AA2E] rounded-xl p-4 bg-[#FDFBF2]';

    const followUpHeading = document.createElement('h4');
    followUpHeading.className = 'text-xs font-bold uppercase tracking-wider text-[#7A5908] mb-1.5';
    followUpHeading.textContent = 'Student follow-up context';

    const followUpBody = document.createElement('p');
    followUpBody.className = followUpText
        ? 'text-sm text-[#212825] leading-relaxed whitespace-pre-wrap'
        : 'text-xs text-[#61756B] italic';
    followUpBody.textContent = followUpText || 'No additional context described by the student.';

    followUpSection.append(followUpHeading, followUpBody);
    anchor.after(followUpSection);
    anchor = followUpSection;

    const feelingsSection = document.createElement('section');
    feelingsSection.id = 'modalStudentFeelings';
    feelingsSection.className = 'mt-4 border border-[#CFD9D4] rounded-xl p-4 bg-[#FFFFFF]';

    const feelingsHeading = document.createElement('h4');
    feelingsHeading.className = 'text-xs font-bold uppercase tracking-wider text-[#235D3A] mb-2.5';
    feelingsHeading.textContent = 'Student-selected feelings';
    feelingsSection.append(feelingsHeading);

    const parsedFeelings = parseStudentEmotions(vent.emotions);
    if (parsedFeelings.length > 0) {
        const chipList = document.createElement('div');
        chipList.className = 'flex flex-wrap gap-2';
        parsedFeelings.forEach(({ label, emoji }) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#FCF5DE] text-[#212825] border border-[#E7D49A]';
            if (emoji) {
                const emojiSpan = document.createElement('span');
                emojiSpan.setAttribute('aria-hidden', 'true');
                emojiSpan.textContent = emoji;
                chip.append(emojiSpan);
            }
            const textSpan = document.createElement('span');
            textSpan.textContent = label;
            chip.append(textSpan);
            chipList.append(chip);
        });
        feelingsSection.append(chipList);
    } else {
        const emptyNote = document.createElement('p');
        emptyNote.className = 'text-xs text-[#61756B]';
        emptyNote.textContent = 'None selected by student';
        feelingsSection.append(emptyNote);
    }
    anchor.after(feelingsSection);
    anchor = feelingsSection;

    const screening = vent.screening && typeof vent.screening === 'object' ? vent.screening : {};

    if (screening.guardian_alert_held) {
        const holdSection = document.createElement('section');
        holdSection.id = 'modalGuardianHold';
        holdSection.className = 'mt-4 border border-[#F2D2AE] border-l-4 border-l-[#B85D0C] rounded-xl p-4 bg-[#FEF5EB]';

        const holdHeading = document.createElement('h4');
        holdHeading.className = 'text-xs font-bold uppercase tracking-wider text-[#8A4409] mb-1';
        holdHeading.textContent = 'Guardian SMS held for student safety';

        const holdReason = document.createElement('p');
        holdReason.className = 'text-sm text-[#6E3506] leading-relaxed';
        holdReason.textContent = screening.guardian_hold_label || 'Parent or guardian contact was held to protect student safety.';

        holdSection.append(holdHeading, holdReason);
        anchor.after(holdSection);
        anchor = holdSection;
    }

    const qSection = document.createElement('section');
    qSection.id = 'modalQuestionnaires';
    qSection.className = 'mt-4 border border-[#CFD9D4] rounded-xl p-4 bg-[#FFFFFF]';

    const qHeading = document.createElement('h4');
    qHeading.className = 'text-xs font-bold uppercase tracking-wider text-[#235D3A] mb-2.5';
    qHeading.textContent = 'PHQ-9 and GAD-7 check-in scores';
    qSection.append(qHeading);

    const qGrid = document.createElement('div');
    qGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3';

    const hasPhq9 = screening.completed && Number.isFinite(Number(screening.phq9_score));
    const hasGad7 = screening.completed && Number.isFinite(Number(screening.gad7_score));

    const phqCard = document.createElement('div');
    phqCard.className = 'rounded-xl border border-[#CFD9D4] bg-[#F4F7F5] px-4 py-3';
    const phqLabel = document.createElement('p');
    phqLabel.className = 'text-xs font-semibold text-[#4D5D55] uppercase tracking-wider';
    phqLabel.textContent = 'PHQ-9';
    const phqValue = document.createElement('p');
    phqValue.className = hasPhq9
        ? 'text-base font-bold tabular-nums text-[#212825] mt-1'
        : 'text-sm font-semibold text-[#61756B] mt-1';
    phqValue.textContent = hasPhq9 ? `${Number(screening.phq9_score)} / 27` : 'Not completed';
    phqCard.append(phqLabel, phqValue);

    const gadCard = document.createElement('div');
    gadCard.className = 'rounded-xl border border-[#CFD9D4] bg-[#F4F7F5] px-4 py-3';
    const gadLabel = document.createElement('p');
    gadLabel.className = 'text-xs font-semibold text-[#4D5D55] uppercase tracking-wider';
    gadLabel.textContent = 'GAD-7';
    const gadValue = document.createElement('p');
    gadValue.className = hasGad7
        ? 'text-base font-bold tabular-nums text-[#212825] mt-1'
        : 'text-sm font-semibold text-[#61756B] mt-1';
    gadValue.textContent = hasGad7 ? `${Number(screening.gad7_score)} / 21` : 'Not completed';
    gadCard.append(gadLabel, gadValue);

    qGrid.append(phqCard, gadCard);
    qSection.append(qGrid);

    if (screening.phq9_item9_positive) {
        const item9Banner = document.createElement('p');
        item9Banner.id = 'modalItem9Alert';
        item9Banner.className = 'mt-3 px-3.5 py-2.5 rounded-xl bg-[#FDF1F0] border border-[#F1C4C1] text-xs font-bold text-[#A62620]';
        item9Banner.textContent = 'PHQ-9 Item 9 positive — Prompt counselor review recommended.';
        qSection.append(item9Banner);
    }

    const qNote = document.createElement('p');
    qNote.className = 'text-xs text-[#61756B] mt-2.5 leading-relaxed';
    qNote.textContent = 'Scored separately from the vent review priority and excluded from guardian SMS triggers.';
    qSection.append(qNote);

    anchor.after(qSection);
    anchor = qSection;

    let panel = document.getElementById('screeningExplanation');
    if (!panel) {
        panel = document.createElement('section');
        panel.id = 'screeningExplanation';
        panel.className = 'mt-4 border border-[#C9D8CE] rounded-xl p-4 sm:p-5 bg-[#F4F7F5]';
    }
    anchor.after(panel);
    panel.replaceChildren();

    const title = document.createElement('h4');
    title.className = 'text-sm font-bold text-[#12331F] tracking-tight mb-3.5 pb-2.5 border-b border-[#CFD9D4]';
    title.textContent = 'Screening analysis';
    panel.append(title);

    const riskLevel = (vent.risk_level || 'UNAVAILABLE').toUpperCase();
    const numericScore = Number(vent.risk_percent);
    const formattedScore = Number.isFinite(numericScore) ? `${Math.round(numericScore)}%` : '—';
    const badgeStyles = {
        CRITICAL: { pill: 'bg-[#FDF1F0] text-[#A62620] border-[#F1C4C1]', dot: 'bg-[#C4322B]' },
        HIGH: { pill: 'bg-[#FEF5EB] text-[#9A4D09] border-[#F2D2AE]', dot: 'bg-[#D97706]' },
        MEDIUM: { pill: 'bg-[#EFF5FC] text-[#1F4B91] border-[#C3D7F2]', dot: 'bg-[#2558A8]' },
        LOW: { pill: 'bg-[#ECF7F0] text-[#165932] border-[#BFE2CC]', dot: 'bg-[#1B6B3D]' },
    };
    const riskStyle = badgeStyles[riskLevel] || { pill: 'bg-[#FFFFFF] text-[#4D5D55] border-[#CFD9D4]', dot: 'bg-[#61756B]' };

    const priorityBlock = document.createElement('div');
    priorityBlock.className = 'mb-4';
    const priorityTerm = document.createElement('p');
    priorityTerm.className = 'text-xs font-semibold text-[#4D5D55] mb-1.5';
    priorityTerm.textContent = 'Review priority';
    const priorityRow = document.createElement('div');
    priorityRow.className = 'flex items-center flex-wrap gap-2.5';
    const priorityBadge = document.createElement('span');
    priorityBadge.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${riskStyle.pill}`;
    const priorityDot = document.createElement('span');
    priorityDot.className = `w-2 h-2 rounded-full ${riskStyle.dot}`;
    priorityDot.setAttribute('aria-hidden', 'true');
    priorityBadge.append(priorityDot, document.createTextNode(riskLevel));
    const priorityScore = document.createElement('span');
    priorityScore.className = 'text-sm font-semibold tabular-nums text-[#212825] bg-[#FFFFFF] border border-[#CFD9D4] rounded-lg px-2.5 py-0.5';
    priorityScore.textContent = `Severity score: ${formattedScore}`;
    priorityRow.append(priorityBadge, priorityScore);
    priorityBlock.append(priorityTerm, priorityRow);
    const severityLegend = document.getElementById('screeningSeverityLegend');
    if (severityLegend) priorityBlock.append(severityLegend.content.cloneNode(true));
    panel.append(priorityBlock);

    const sources = {
        model: 'Automated ML + Context Screening',
        groq: 'Automated Context Screening',
        gemini: 'Automated Context Screening',
        local: 'Keyword Safety Screening',
        unknown: 'Source unavailable for this entry',
    };

    const cleanedReasoning = cleanScreeningText(vent.screening_analysis?.reasoning, riskLevel);
    const explanationBlock = document.createElement('div');
    explanationBlock.className = 'mb-3.5';
    const explanationTerm = document.createElement('p');
    explanationTerm.className = 'text-xs font-semibold text-[#4D5D55] mb-1.5';
    explanationTerm.textContent = 'Why this priority was suggested';
    const explanationBox = document.createElement('p');
    explanationBox.className = 'text-sm text-[#212825] leading-relaxed whitespace-pre-line bg-[#FFFFFF] border border-[#CFD9D4] rounded-xl px-4 py-3';
    explanationBox.textContent = cleanedReasoning || (riskLevel === 'CRITICAL'
        ? 'Critical priority was recorded. A detailed reason is unavailable for this entry. Review the full message promptly.'
        : 'No detailed explanation was recorded for this entry. Review the student message directly.');
    explanationBlock.append(explanationTerm, explanationBox);
    panel.append(explanationBlock);

    const clarifications = Array.isArray(screening.clarifications) ? screening.clarifications : [];
    const clarBlock = document.createElement('div');
    clarBlock.id = 'modalClarifications';
    clarBlock.className = 'mb-3.5';
    const clarTerm = document.createElement('p');
    clarTerm.className = 'text-xs font-semibold text-[#4D5D55] mb-1.5';
    clarTerm.textContent = 'What still needs clarification';
    clarBlock.append(clarTerm);
    if (clarifications.length > 0) {
        const clarList = document.createElement('ul');
        clarList.className = 'list-disc pl-5 space-y-1.5 text-sm text-[#212825] bg-[#FFFFFF] border border-[#CFD9D4] rounded-xl px-4 py-3';
        clarifications.forEach(item => {
            const li = document.createElement('li');
            li.textContent = item;
            clarList.append(li);
        });
        clarBlock.append(clarList);
    } else {
        const clarEmpty = document.createElement('p');
        clarEmpty.className = 'text-xs text-[#61756B] bg-[#FFFFFF] border border-[#CFD9D4] rounded-xl px-4 py-2.5';
        clarEmpty.textContent = 'No automated clarification flags were raised for this entry.';
        clarBlock.append(clarEmpty);
    }
    panel.append(clarBlock);

    const metaRows = [
        ['Analysis source', sources[vent.analysis_source] || sources.unknown],
    ];
    const trajectories = {
        ESCALATING: 'Escalating (repeated high-risk check-ins)',
        IMPROVING: 'Improving',
        STABLE: 'Stable',
    };
    if (trajectories[vent.trajectory]) {
        metaRows.push(['Recent 14-day pattern', trajectories[vent.trajectory]]);
    }

    const metaGrid = document.createElement('div');
    metaGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3.5';
    metaRows.forEach(([label, value]) => {
        const block = document.createElement('div');
        block.className = 'bg-[#FFFFFF] border border-[#CFD9D4] rounded-xl px-3.5 py-2.5';
        const term = document.createElement('p');
        term.className = 'text-xs font-semibold text-[#61756B] mb-0.5';
        term.textContent = label;
        const detail = document.createElement('p');
        detail.className = 'text-sm font-medium text-[#212825] leading-snug whitespace-pre-line';
        detail.textContent = value;
        block.append(term, detail);
        metaGrid.append(block);
    });
    panel.append(metaGrid);

    const note = document.createElement('p');
    note.className = 'text-xs text-[#4D5D55] leading-relaxed border-t border-[#CFD9D4] pt-3 mt-1';
    const reminderLabel = document.createElement('strong');
    reminderLabel.className = 'font-semibold text-[#12331F]';
    reminderLabel.textContent = 'Clinical reminder: ';
    note.append(
        reminderLabel,
        'This automated screening is a triage aid only and does not replace a licensed psychologist, mental health professional, or clinical judgment. Always confirm meaning and context directly with the student before deciding on follow-up.'
    );
    panel.append(note);
}
