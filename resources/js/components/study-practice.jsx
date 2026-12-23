import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

function shuffle(items) {
    const result = [...items];
    for (let index = result.length - 1; index > 0; index--) {
        const other = Math.floor(Math.random() * (index + 1));
        [result[index], result[other]] = [result[other], result[index]];
    }
    return result;
}

export default function StudyPractice({ words = [], exercises = [], title, retryLabel, readingLabel = 'Chọn cách đọc' }) {
    const [round, setRound] = useState(null);
    const [answers, setAnswers] = useState([]);
    const [index, setIndex] = useState(0);

    function begin(field, questions) {
        setRound({ field, questions });
        setIndex(0);
        setAnswers([]);
    }

    function start(field, pool = field === 'grammar' ? exercises : words) {
        if (field === 'grammar') {
            begin(field, shuffle(pool).map(exercise => ({
                ...exercise,
                options: shuffle(exercise.options),
            })));
            return;
        }
        const labelFor = word => field === 'meaning_vi' ? word.meaning_vi : word.example?.reading ?? word.reading;
        const promptFor = word => field === 'reading' ? word.example?.word ?? word.word : word.word;
        const eligible = words.filter(word => labelFor(word)?.trim());
        const labels = [...new Set(eligible.map(word => labelFor(word).trim()))];
        const candidates = pool.filter(word => labelFor(word)?.trim());
        const uniquePrompts = new Map(candidates.map(word => [promptFor(word), word]));
        const questions = shuffle([...uniquePrompts.values()]).slice(0, 10).map(word => {
            const correct = labelFor(word).trim();
            const distractors = shuffle(labels.filter(label => label !== correct)).slice(0, 3);
            return { word, prompt: promptFor(word), correct, options: shuffle([correct, ...distractors]) };
        });
        begin(field, questions);
    }

    const question = round?.questions[index];
    const selected = answers[index];
    const isGrammar = round?.field === 'grammar';
    const isReading = round?.field === 'reading';
    const questionType = isGrammar ? 'Điền vào chỗ trống' : isReading ? readingLabel : 'Chọn nghĩa tiếng Việt';
    const missed = round?.questions.filter(({ correct }, position) => answers[position] !== correct) ?? [];

    return <Card className="mb-5 border shadow-none">
        <CardContent className="space-y-4">
            <h2 className="text-lg font-bold">{title}</h2>
            {!round && (exercises.length > 0 ? <Button onClick={() => start('grammar')}>Điền vào chỗ trống</Button> :
                <div className="flex flex-wrap gap-2">
                    <Button onClick={() => start('meaning_vi')}>Chọn nghĩa tiếng Việt</Button>
                    <Button variant="outline" onClick={() => start('reading')}>{readingLabel}</Button>
                </div>)}
            {question && <>
                <div>
                    <p className="text-sm text-muted-foreground">Câu {index + 1}/{round.questions.length} · {questionType}</p>
                    <p lang="ja" className="mt-2 text-2xl font-bold">{question.prompt}</p>
                </div>
                <div className="grid gap-2 sm:grid-cols-2" role="group" aria-label="Các đáp án">
                    {question.options.map(option => <Button
                        key={option}
                        lang={isReading || isGrammar ? 'ja' : 'vi'}
                        variant={selected === option ? 'secondary' : 'outline'}
                        className="h-auto min-h-9 justify-start whitespace-normal text-left"
                        disabled={selected !== undefined}
                        onClick={() => setAnswers([...answers, option])}
                    >{option}</Button>)}
                </div>
                {selected !== undefined && <div className="flex flex-wrap items-center justify-between gap-3">
                    <p role="status" className="text-sm">
                        <strong>{selected === question.correct ? 'Đúng!' : 'Chưa đúng.'}</strong>{' '}
                        {isGrammar ? <>
                            <span lang="ja">{question.prompt.replace('［　］', question.correct)}</span>
                            {' · '}{question.explanation}
                        </> : <>
                            <span lang="ja">{question.prompt}{(isReading || question.word.reading) && `（${isReading ? question.correct : question.word.reading}）`}</span>
                            {' · '}{isReading && question.word.example ? question.word.example.meaning_vi : question.word.meaning_vi}
                        </>}
                    </p>
                    <Button onClick={() => setIndex(index + 1)}>{index + 1 < round.questions.length ? 'Câu tiếp theo' : 'Xem kết quả'}</Button>
                </div>}
            </>}
            {round && !question && <>
                <p role="status" className="font-semibold">Bạn trả lời đúng {round.questions.length - missed.length}/{round.questions.length} câu.</p>
                <div className="flex flex-wrap gap-2">
                    {missed.length > 0 && <Button onClick={() => start(round.field, isGrammar ? missed : missed.map(item => item.word))}>{retryLabel}</Button>}
                    <Button variant="outline" onClick={() => start(round.field)}>Làm lượt mới</Button>
                    {!isGrammar && <Button variant="outline" onClick={() => setRound(null)}>Đổi dạng câu hỏi</Button>}
                </div>
            </>}
        </CardContent>
    </Card>;
}
