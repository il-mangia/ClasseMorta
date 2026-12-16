const CM_GRADES = (() => {
    const letterValues = Object.freeze({ o: 10, ds: 9, b: 8, dc: 7, s: 6, i: 5.5, np: 4 });
    const nonGrades = new Set(['-', '+', 'g', 'nc', 'es', 'cp']);
    const epsilon = 1e-9;

    function number(value) {
        const input = String(value ?? '').trim().replace(',', '.').replace(/\s*½$/, '.5');
        if (!/^(?:\d+(?:\.\d+)?|\.\d+)$/.test(input)) return null;
        const result = Number(input);
        return Number.isFinite(result) ? result : null;
    }

    function gradeData(input) {
        const grade = input && typeof input === 'object' ? input : { value: input };
        const code = String(grade.value ?? '').trim().toLowerCase();
        const isLetter = Object.hasOwn(letterValues, code);
        const value = isLetter ? letterValues[code] : (number(grade.decimal_value) ?? number(grade.value));
        const weight = (grade.weight_factor == null ? 100 : number(grade.weight_factor) ?? 100) / 100;
        // I giudizi mappati da ClasseMorta possono essere esclusi dalla media numerica di ClasseViva
        // perché non hanno un valore decimale. Manteniamo la scala decisa dal progetto.
        const excluded = grade.canceled || nonGrades.has(code) || weight === 0
            || (!isLetter && (grade.no_average || String(grade.color).trim().toLowerCase() === 'blue'));
        return { value: value !== null && value <= 10 ? value : null, weight, excluded };
    }

    function score(grade) {
        const data = gradeData(grade);
        return data.excluded ? null : data.value;
    }

    function band(grade) {
        const { value, excluded } = gradeData(grade);
        if (excluded) return 'blue';
        if (value === null) return null;
        if (value >= 6) return 'green';
        if (value >= 5) return 'orange';
        return 'red';
    }

    function summarize(grades) {
        let sum = 0;
        let weight = 0;
        let count = 0;
        let min = null;
        let max = null;
        for (const grade of grades) {
            const data = gradeData(grade);
            if (data.excluded || data.value === null) continue;
            const value = data.value;
            sum += value * data.weight;
            weight += data.weight;
            count++;
            min = min === null ? value : Math.min(min, value);
            max = max === null ? value : Math.max(max, value);
        }
        return { sum, weight, count, min, max, average: weight ? sum / weight : null };
    }

    function groupBy(grades, key) {
        const groups = new Map();
        for (const grade of grades) {
            const label = key(grade);
            if (!groups.has(label)) groups.set(label, []);
            groups.get(label).push(grade);
        }
        return groups;
    }

    const subjectOf = grade => String(grade.subject ?? '').trim() || 'Materia';
    const periodOf = grade => String(grade.period ?? '').trim();

    function subjects(grades) {
        return Array.from(groupBy(grades, subjectOf), ([subject, entries]) => ({
            subject, entries, average: summarize(entries).average
        }))
            .filter(group => group.average !== null)
            .sort((a, b) => a.subject.localeCompare(b.subject));
    }

    function generalAverage(groups) {
        return groups.length ? groups.reduce((sum, group) => sum + group.average, 0) / groups.length : null;
    }

    function recovery(grades) {
        const { average, weight, sum } = summarize(grades);
        const deficit = 6 * weight - sum;
        if (average === null || deficit <= epsilon) return null;
        // I voti futuri sono ipotizzati a peso pieno. Ogni 10 copre 4 punti del deficit.
        const votesNeeded = Math.max(1, Math.ceil(deficit / 4 - epsilon));
        const lastGrade = Math.min(10, Math.ceil((6 + deficit - 4 * (votesNeeded - 1)) * 100 - epsilon) / 100);
        return { average, votesNeeded, lastGrade };
    }

    return { score, band, summarize, groupBy, subjectOf, periodOf, subjects, generalAverage, recovery };
})();

if (typeof module !== 'undefined' && module.exports) module.exports = CM_GRADES;
