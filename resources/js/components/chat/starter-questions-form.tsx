import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { PlusIcon, TrashIcon } from '@/components/icons';
import { Button } from '@/components/ui/button';
import { Card, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/workspaces/starter-questions';

export function StarterQuestionsForm({
    workspaceId,
    questions,
    max,
}: {
    workspaceId: number;
    questions: string[];
    max: number;
}) {
    const form = useForm({
        questions: questions.length > 0 ? questions : [''],
    });

    function setQuestion(index: number, value: string) {
        form.setData(
            'questions',
            form.data.questions.map((question, position) =>
                position === index ? value : question,
            ),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.put(update.url(workspaceId), { preserveScroll: true });
    }

    const errors = form.errors as Record<string, string | undefined>;

    return (
        <Card>
            <CardHeader
                title="Suggested questions"
                description="Shown as one-tap starters in the chat console and the website widget."
            />
            <form onSubmit={submit} className="grid gap-3 p-6">
                {form.data.questions.map((question, index) => (
                    <div key={index} className="grid gap-1">
                        <div className="flex gap-2">
                            <Input
                                value={question}
                                maxLength={200}
                                onChange={(event) =>
                                    setQuestion(index, event.target.value)
                                }
                                placeholder="e.g. How much does an initial consultation cost?"
                                aria-label={`Suggested question ${index + 1}`}
                            />
                            <button
                                type="button"
                                aria-label="Remove question"
                                onClick={() =>
                                    form.setData(
                                        'questions',
                                        form.data.questions.filter(
                                            (_, position) => position !== index,
                                        ),
                                    )
                                }
                                className="rounded-lg px-2 text-slate-400 hover:bg-red-50 hover:text-red-600"
                            >
                                <TrashIcon className="size-4" />
                            </button>
                        </div>
                        {errors[`questions.${index}`] && (
                            <p className="text-sm text-red-600">
                                {errors[`questions.${index}`]}
                            </p>
                        )}
                    </div>
                ))}
                {errors.questions && (
                    <p className="text-sm text-red-600">{errors.questions}</p>
                )}
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button
                        variant="ghost"
                        size="sm"
                        icon={<PlusIcon className="size-4" />}
                        disabled={form.data.questions.length >= max}
                        onClick={() =>
                            form.setData('questions', [
                                ...form.data.questions,
                                '',
                            ])
                        }
                    >
                        Add question
                    </Button>
                    <Button type="submit" loading={form.processing}>
                        Save questions
                    </Button>
                </div>
            </form>
        </Card>
    );
}
