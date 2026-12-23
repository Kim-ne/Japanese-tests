import { createRoot } from 'react-dom/client';
import { createInertiaApp, Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import StudyPractice from '@/components/study-practice';
import '../css/study.css';

const SOMATOME_TOPICS = ['Việc nhà', 'Đi lại và việc vặt', 'Ra ngoài và mua sắm', 'Học tập và công việc', 'Con người và sức khỏe', 'Phó từ và động từ'];

const SKILLS = { mixed: 'Ôn theo chủ đề', grammar: 'Ngữ pháp', vocab: 'Từ vựng', kanji: 'Kanji' };

function StudyLayout({ title, crumbs, signedIn, csrfToken, children }) {
    return <>
        <Head title={`${title} · JP`} />
        <header className="border-b bg-card">
            <nav aria-label="Điều hướng chính" className="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center gap-x-5 gap-y-2 px-4 py-2 text-sm sm:px-8">
                <a href="/dashboard" className="text-2xl font-bold tracking-tight text-primary">JP</a>
                <Link href="/levels" aria-current="page" className="font-semibold text-primary">Ôn tập</Link>
                <a href="/exams" className="text-muted-foreground hover:text-foreground">Thi thử</a>
                <div className="ml-auto flex items-center gap-3">
                    {signedIn ? <>
                        <a href="/profile" className="text-muted-foreground hover:text-foreground">Tài khoản</a>
                        <form method="post" action="/logout">
                            <input type="hidden" name="_token" value={csrfToken} />
                            <Button variant="outline" size="sm" type="submit">Đăng xuất</Button>
                        </form>
                    </> : <>
                        <a className="text-muted-foreground hover:text-foreground" href="/register">Đăng ký</a>
                        <Button asChild variant="outline" size="sm"><a href="/login">Đăng nhập</a></Button>
                    </>}
                </div>
            </nav>
        </header>
        <main className="mx-auto max-w-6xl px-4 py-7 sm:px-8 sm:py-10">
            {crumbs.length > 0 && <nav aria-label="Đường dẫn ôn tập" className="mb-4 flex flex-wrap gap-2 text-sm text-muted-foreground">
                {crumbs.map(({ href, text }, index) => <span key={href} className="flex gap-2">
                    {index > 0 && <span aria-hidden="true">/</span>}
                    <Link href={href} className="hover:text-primary hover:underline">{text}</Link>
                </span>)}
            </nav>}
            <h1 className="mb-7 text-3xl font-bold tracking-tight sm:text-4xl">{title}</h1>
            {children}
        </main>
    </>;
}

function Progress({ item }) {
    const total = item.lessons_count ?? 0;
    if (!total) return null;
    const done = item.completed_lessons_count ?? 0;
    return <div className="mt-3 flex items-center gap-3 text-xs text-muted-foreground">
        <progress value={done} max={total} aria-label="Tiến độ ôn tập" className="h-2 w-full accent-primary" />
        <span>{Math.floor(done * 100 / total)}%</span>
    </div>;
}

function CourseCard({ href, title, detail, item, signedIn }) {
    return <Card className="h-full border shadow-none hover:border-primary/50">
        <CardContent>
            <Link href={href} className="font-semibold text-primary hover:underline">{title}</Link>
            {detail && <p className="mt-1 text-sm text-muted-foreground">{detail}</p>}
            {signedIn && item && <Progress item={item} />}
        </CardContent>
    </Card>;
}

function LessonList({ lessons, signedIn, daily = false }) {
    if (!lessons.length) return <p className="text-muted-foreground">Chưa có bài học.</p>;
    return <ol className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {lessons.map(lesson => <li key={lesson.id}>
            <Link href={lesson.href} className="flex h-full gap-3 rounded-xl border bg-card px-4 py-4 hover:border-primary/50 hover:bg-accent">
                <span className="shrink-0 text-sm font-semibold text-primary">{daily ? `Ngày ${(lesson.number - 1) % 7 + 1}` : `Bài ${lesson.number}`}</span>
                <span className="font-medium">{lesson.title}</span>
                {signedIn && lesson.completed && <Badge className="ml-auto">Đã học</Badge>}
            </Link>
        </li>)}
    </ol>;
}

function Grammar({ points }) {
    return <section aria-label="Ngữ pháp" className="grid gap-4">
        {points.map(point => <Card key={point.id} className="border shadow-none">
            <CardContent>
                <h2 className="text-xl font-semibold text-primary" lang="ja">{point.pattern}</h2>
                <p className="mt-2">{point.meaning}</p>
                {point.connection && <p className="mt-2 text-sm"><strong>Cách kết hợp</strong> {point.connection}</p>}
                {point.note && <p className="mt-2 text-sm text-muted-foreground">{point.note}</p>}
                {point.examples.map(example => <div key={example.id} className="mt-4 rounded-lg bg-muted px-4 py-3">
                    <p lang="ja" className="font-semibold">{example.jp_text}</p>
                    {example.reading && <p lang="ja" className="mt-1 text-sm text-muted-foreground">{example.reading}</p>}
                    <p className="mt-1 text-sm">{example.meaning_vi}</p>
                </div>)}
            </CardContent>
        </Card>)}
    </section>;
}

function Vocabulary({ words }) {
    const hasType = words.some(word => word.part_of_speech);
    return <div className="overflow-x-auto rounded-xl border bg-card">
        <table className="w-full border-collapse text-left">
            <caption className="sr-only">Từ vựng</caption>
            <thead className="bg-muted text-sm"><tr>
                <th scope="col" className="px-4 py-3">Từ</th>
                <th scope="col" className="px-4 py-3">Nghĩa</th>
                {hasType && <th scope="col" className="px-4 py-3">Từ loại</th>}
            </tr></thead>
            <tbody>{words.map(word => <tr key={word.id} className="border-t">
                <td lang="ja" className="px-4 py-3 text-lg font-semibold"><ruby>{word.word}<rt>{word.reading}</rt></ruby></td>
                <td className="px-4 py-3 text-sm">{word.meaning_vi}</td>
                {hasType && <td className="px-4 py-3 text-sm">{word.part_of_speech}</td>}
            </tr>)}</tbody>
        </table>
    </div>;
}

function Kanji({ entries }) {
    return <section aria-label="Kanji" className="grid gap-4 sm:grid-cols-2">
        {entries.map(entry => <Card key={entry.id} className="border shadow-none">
            <CardContent>
                <div className="flex items-start gap-4">
                    <h2 lang="ja" className="text-4xl font-bold text-primary">{entry.character}</h2>
                    <div><p className="font-semibold">{entry.meaning_vi}</p>
                        <p className="text-sm text-muted-foreground">{[entry.han_viet, entry.stroke_count && `${entry.stroke_count} nét`].filter(Boolean).join(' · ')}</p>
                    </div>
                </div>
                <dl className="mt-4 grid grid-cols-[5rem_1fr] gap-y-1 text-sm">
                    <dt>Âm On</dt><dd lang="ja">{entry.on.join('、') || '—'}</dd>
                    <dt>Âm Kun</dt><dd lang="ja">{entry.kun.join('、') || '—'}</dd>
                </dl>
                <ul className="mt-4 space-y-1 border-t pt-3 text-sm">
                    {entry.words.map(word => <li key={word.id}><ruby lang="ja">{word.word}<rt>{word.reading}</rt></ruby> · {word.meaning_vi}</li>)}
                </ul>
            </CardContent>
        </Card>)}
    </section>;
}

function Section({ lesson, tab }) {
    if (tab === 'grammar' && lesson.grammar.length) return <Grammar points={lesson.grammar} />;
    if (tab === 'vocab' && lesson.vocab.length) return <Vocabulary words={lesson.vocab} />;
    if (tab === 'kanji' && lesson.kanji.length) return <Kanji entries={lesson.kanji} />;
    return <p className="text-muted-foreground">Chưa có nội dung cho phần này.</p>;
}

function LessonNavigation({ previousUrl, nextUrl, label }) {
    if (!previousUrl && !nextUrl) return null;
    return <nav className="my-5 flex flex-wrap gap-2" aria-label={label}>
        {previousUrl && <Button asChild variant="outline"><Link href={previousUrl} rel="prev">← Bài trước</Link></Button>}
        {nextUrl && <Button asChild className="ml-auto"><Link href={nextUrl} rel="next">Bài tiếp theo →</Link></Button>}
    </nav>;
}

function Completion({ lesson, signedIn, csrfToken, completionUrl }) {
    return <div className="my-4 flex justify-end">
        {signedIn ? <form method="post" action={completionUrl}>
            <input type="hidden" name="_token" value={csrfToken} />
            <Button variant={lesson.completed ? 'secondary' : 'outline'} size="sm" type="submit" aria-pressed={lesson.completed}>
                {lesson.completed ? 'Đã học · Bỏ đánh dấu' : 'Đánh dấu đã học phần này'}
            </Button>
        </form> : <Button variant="outline" size="sm" asChild><a href="/login">Đăng nhập để lưu tiến độ</a></Button>}
    </div>;
}

function Study(props) {
    const { page, signedIn, csrfToken, levels, level, books, book, lessons, lesson, course, tab, tabs, status, previousUrl, nextUrl, unifiedLesson } = props;
    const crumbs = page === 'levels' ? [] : [{ href: '/levels', text: 'Ôn tập JLPT' }];
    if (level?.href) crumbs.push({ href: level.href, text: level.code });
    if (course) crumbs.push({ href: course.href, text: course.title });
    const title = lesson ? `${props.lessonLabel ?? `Bài ${lesson.number}`}. ${lesson.title}` : book?.title ?? level?.name ?? props.courseTitle ?? 'Ôn tập JLPT';
    return <StudyLayout title={title} crumbs={crumbs} signedIn={signedIn} csrfToken={csrfToken}>
        {page === 'levels' && <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {levels.map(item => <CourseCard key={item.id} {...item} item={item} title={item.name} detail={`${item.lessons_count} bài ôn tập`} signedIn={signedIn} />)}
        </div>}
        {page === 'level' && <>
            {signedIn && <Progress item={level} />}
            {props.minna && <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-accent p-4">
                <h2 className="text-lg font-semibold">{props.minna.title}</h2>
                <Button asChild><Link href={props.minna.href}>Mở {props.minna.lessons_count} bài học</Link></Button>
            </div>}
            <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {books.map(item => <CourseCard key={item.id} {...item} item={item} detail={`${SKILLS[item.skill]} · ${item.lessons_count} bài`} signedIn={signedIn} />)}
            </div>
            {!books.length && <p className="text-muted-foreground">Cấp độ này chưa có bài ôn tập.</p>}
        </>}
        {page === 'book' && <>
            {signedIn && <div className="mb-5"><Progress item={book} /></div>}
            {props.weeks ? <div className="space-y-6">
                {props.weeks.map((week, index) => <section key={week[0].id}>
                    <h2 className="mb-3 text-xl font-bold">Tuần {index + 1} · {SOMATOME_TOPICS[index]}</h2>
                    <LessonList lessons={week} signedIn={signedIn} daily />
                </section>)}
            </div> : <LessonList lessons={lessons} signedIn={signedIn} />}
        </>}
        {page === 'minna-index' && <LessonList lessons={lessons} />}
        {lesson && <>
            {status && <p role="status" className="mb-4 rounded-md border bg-accent p-3 text-sm">{status}</p>}
            {page === 'minna-lesson' ? <Tabs value={tab} activationMode="manual" onValueChange={key => router.visit(tabs[key].href)}>
                <TabsList className="w-full sm:w-fit" aria-label="Các phần của bài">
                    {Object.entries(tabs).map(([key, item]) => <TabsTrigger key={key} value={key}>{item.title}</TabsTrigger>)}
                </TabsList>
                <LessonNavigation previousUrl={previousUrl} nextUrl={nextUrl} label="Chuyển bài ở đầu trang" />
                <Completion {...props} />
                <TabsContent key={tab} value={tab}>
                    {props.somatomeUrl && <Button asChild className="mb-5"><Link href={props.somatomeUrl}>Mở Từ vựng Sōmatome N3</Link></Button>}
                    {tab === 'grammar' && props.grammarPractice?.length > 0 &&
                        <StudyPractice key={lesson.id} exercises={props.grammarPractice} title="Luyện tập ngữ pháp" retryLabel="Làm lại câu sai" />}
                    {tab === 'vocab' && props.vocabularyPractice && lesson.vocab.length >= 4 &&
                        <StudyPractice key={lesson.id} words={lesson.vocab} title="Luyện tập từ vựng" retryLabel="Luyện lại từ sai" />}
                    {tab === 'kanji' && props.kanjiPractice && lesson.kanji.length >= 4 &&
                        <StudyPractice
                            key={lesson.id}
                            words={lesson.kanji.map(entry => ({
                                word: entry.character,
                                meaning_vi: entry.meaning_vi,
                                example: entry.words[0],
                            }))}
                            title="Luyện tập Kanji"
                            readingLabel="Đọc từ chứa Kanji"
                            retryLabel="Luyện lại chữ sai"
                        />}
                    <Section lesson={lesson} tab={tab} />
                </TabsContent>
                <LessonNavigation previousUrl={previousUrl} nextUrl={nextUrl} label="Chuyển bài ở cuối trang" />
            </Tabs> : <>
                {unifiedLesson && <Button asChild><Link href={unifiedLesson}>Mở bài học chung</Link></Button>}
                <LessonNavigation previousUrl={previousUrl} nextUrl={nextUrl} label="Chuyển ngày học" />
                <Completion {...props} />
                {props.vocabularyPractice && <StudyPractice
                    key={lesson.id}
                    words={lesson.vocab}
                    title={props.weeklyReview ? 'Luyện tổng hợp trong tuần' : 'Luyện tập từ vựng'}
                    retryLabel="Luyện lại từ sai"
                />}
                <div className="space-y-7">
                    {Object.entries(SKILLS).filter(([key]) => lesson[key]?.length && !(props.weeklyReview && key === 'vocab')).map(([key,label]) => <section key={key}>
                        <h2 className="mb-3 text-xl font-bold">{label}</h2><Section lesson={lesson} tab={key} />
                    </section>)}
                </div>
            </>}
        </>}
    </StudyLayout>;
}

createInertiaApp({
    resolve: () => Study,
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
