<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import Card from '@/Components/Common/Card.vue';
import PageTitle from '@/Components/Common/PageTitle.vue';
import MainContainer from '@/packages/ui/src/MainContainer.vue';
import PrimaryButton from '@/packages/ui/src/Buttons/PrimaryButton.vue';
import Checkbox from '@/packages/ui/src/Input/Checkbox.vue';
import InputError from '@/packages/ui/src/Input/InputError.vue';
import InputLabel from '@/packages/ui/src/Input/InputLabel.vue';
import TextInput from '@/packages/ui/src/Input/TextInput.vue';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/packages/ui/src';
import { CircleStackIcon } from '@heroicons/vue/16/solid';
import { DocumentArrowUpIcon, FolderOpenIcon } from '@heroicons/vue/24/outline';
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

type Settings = {
    enabled: boolean;
    root_path: string;
    subdirectory: string;
    time: string;
    timezone: string;
    retention_days: number;
    output_format: 'dump' | 'sql' | 'both';
};

type BackupRun = {
    id: number;
    status: string;
    filename: string | null;
    size_bytes: number | null;
    validated: boolean;
    error: string | null;
    started_at: string | null;
    finished_at: string | null;
};

type BackupDirectory = {
    path: string;
    host_path: string | null;
    container_path: string;
    exists: boolean;
    readable: boolean;
    writable: boolean;
    message: string;
};

type BackupFile = {
    name: string;
    size_bytes: number;
    modified_at: string;
};

type DetectedDirectory = {
    path: string;
    mount_path: string;
    recommended: boolean;
};

const props = defineProps<{
    settings: Settings;
    timezones: string[];
    runs: BackupRun[];
    backupDirectory: BackupDirectory;
    backupFiles: BackupFile[];
    detectedDirectories: DetectedDirectory[];
}>();
const form = useForm({ ...props.settings });
const automaticallySelectedPath = ref<string | null>(null);
const recommendedDirectory = props.detectedDirectories.find((directory) => directory.recommended);
if (
    (!props.backupDirectory.exists || !props.backupDirectory.writable) &&
    recommendedDirectory !== undefined
) {
    form.root_path = recommendedDirectory.path;
    form.subdirectory = '';
    automaticallySelectedPath.value = recommendedDirectory.path;
}
const formDestination = computed(() => {
    const rootPath = form.root_path.replace(/\/+$/, '');
    return form.subdirectory === '' ? rootPath : `${rootPath}/${form.subdirectory}`;
});
const mountedDirectory = computed({
    get: () =>
        props.detectedDirectories.some((directory) => directory.path === formDestination.value)
            ? formDestination.value
            : '',
    set: (path: string) => {
        form.root_path = path;
        form.subdirectory = '';
        form.clearErrors('root_path', 'subdirectory');
    },
});
const restoreForm = useForm<{ backup: File | null; confirmation: string }>({
    backup: null,
    confirmation: '',
});
const restoreFilename = computed(() => restoreForm.backup?.name ?? 'Choose a backup file');

function save() {
    form.put(route('database-backups.update'), { preserveScroll: true });
}

function selectRestoreFile(event: Event) {
    restoreForm.backup = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function restore() {
    restoreForm.post(route('database-backups.restore'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => restoreForm.reset(),
    });
}

function formatSize(bytes: number | null) {
    return bytes === null ? '—' : `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function formatDate(value: string | null) {
    return value === null ? '—' : dateFormatter.format(new Date(value));
}
</script>

<template>
    <AppLayout title="Database Backups" data-testid="database_backups_view">
        <MainContainer class="py-5 border-b border-default-background-separator flex items-center">
            <PageTitle :icon="CircleStackIcon" title="Database Backups" />
        </MainContainer>

        <MainContainer class="py-6">
            <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(300px,1fr)]">
                <section class="space-y-6">
                    <div class="mb-2 text-sm font-medium">Backup schedule</div>
                    <Card>
                        <form class="p-5 space-y-5" @submit.prevent="save">
                            <label class="flex items-start gap-3">
                                <Checkbox
                                    id="backup-enabled"
                                    v-model:checked="form.enabled"
                                    class="mt-0.5" />
                                <span>
                                    <span class="block text-sm font-medium"
                                        >Enable daily backups</span
                                    >
                                    <span class="block text-sm text-text-secondary"
                                        >The scheduler creates one verified PostgreSQL backup each
                                        day.</span
                                    >
                                </span>
                            </label>

                            <div class="grid gap-5 md:grid-cols-2">
                                <div
                                    v-if="detectedDirectories.length > 0"
                                    class="space-y-1.5 md:col-span-2">
                                    <InputLabel
                                        for="detected-backup-folder"
                                        value="Mounted backup folder" />
                                    <Select v-model="mountedDirectory">
                                        <SelectTrigger
                                            id="detected-backup-folder"
                                            data-testid="detected_backup_folder"
                                            class="w-full">
                                            <SelectValue placeholder="Choose a mounted folder" />
                                        </SelectTrigger>
                                        <SelectContent class="max-h-72">
                                            <SelectItem
                                                v-for="directory in detectedDirectories"
                                                :key="directory.path"
                                                :value="directory.path">
                                                {{ directory.recommended ? 'Recommended — ' : ''
                                                }}{{ directory.path }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p class="text-sm text-text-secondary">
                                        Solidtime found {{ detectedDirectories.length }} writable
                                        {{
                                            detectedDirectories.length === 1 ? 'folder' : 'folders'
                                        }}
                                        mounted into this container. Choose one to use the complete
                                        folder without typing a path.
                                    </p>
                                    <p
                                        v-if="automaticallySelectedPath"
                                        class="text-sm text-amber-700 dark:text-amber-300">
                                        Your previous folder was unavailable, so
                                        {{ automaticallySelectedPath }} was selected. Save the
                                        settings to use it.
                                    </p>
                                    <InputError :message="form.errors.root_path" />
                                </div>

                                <details
                                    v-if="detectedDirectories.length > 0"
                                    class="md:col-span-2 rounded-lg border border-default-background-separator px-4 py-3">
                                    <summary
                                        class="cursor-pointer text-sm font-medium text-text-secondary">
                                        Advanced: enter a container path manually
                                    </summary>
                                    <div class="mt-3 space-y-1.5">
                                        <InputLabel
                                            for="root-path"
                                            value="Backup destination path" />
                                        <TextInput
                                            id="root-path"
                                            v-model="form.root_path"
                                            class="w-full" />
                                        <p class="text-sm text-text-secondary">
                                            The path must already be mounted and writable inside the
                                            container. This setting cannot create a Docker or
                                            TrueNAS mount.
                                        </p>
                                    </div>
                                </details>

                                <div v-else class="space-y-1.5 md:col-span-2">
                                    <InputLabel for="root-path" value="Backup destination path" />
                                    <TextInput
                                        id="root-path"
                                        v-model="form.root_path"
                                        class="w-full" />
                                    <p class="text-sm text-text-secondary">
                                        No writable backup mount was detected. Apply the NovaPro
                                        Compose override, then recreate the app and scheduler
                                        containers.
                                    </p>
                                    <InputError :message="form.errors.root_path" />
                                </div>

                                <div class="space-y-1.5">
                                    <InputLabel for="subdirectory" value="Subfolder (optional)" />
                                    <TextInput
                                        id="subdirectory"
                                        v-model="form.subdirectory"
                                        class="w-full"
                                        placeholder="solidtime" />
                                    <InputError :message="form.errors.subdirectory" />
                                </div>

                                <div class="space-y-1.5">
                                    <InputLabel for="retention" value="Keep backups for (days)" />
                                    <TextInput
                                        id="retention"
                                        v-model="form.retention_days"
                                        type="number"
                                        min="1"
                                        max="3650"
                                        class="w-full" />
                                    <InputError :message="form.errors.retention_days" />
                                </div>

                                <div class="space-y-1.5">
                                    <InputLabel for="backup-time" value="Daily backup time" />
                                    <TextInput
                                        id="backup-time"
                                        v-model="form.time"
                                        type="time"
                                        class="w-full" />
                                    <InputError :message="form.errors.time" />
                                </div>

                                <div class="space-y-1.5">
                                    <InputLabel for="timezone" value="Timezone" />
                                    <Select v-model="form.timezone">
                                        <SelectTrigger id="timezone" class="w-full">
                                            <SelectValue placeholder="Select a timezone" />
                                        </SelectTrigger>
                                        <SelectContent class="max-h-72">
                                            <SelectItem
                                                v-for="timezone in timezones"
                                                :key="timezone"
                                                :value="timezone"
                                                >{{ timezone }}</SelectItem
                                            >
                                        </SelectContent>
                                    </Select>
                                    <InputError :message="form.errors.timezone" />
                                </div>

                                <div class="space-y-1.5">
                                    <InputLabel for="output-format" value="Backup format" />
                                    <Select v-model="form.output_format">
                                        <SelectTrigger id="output-format" class="w-full">
                                            <SelectValue placeholder="Select a format" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="dump"
                                                >PostgreSQL archive (.dump)</SelectItem
                                            >
                                            <SelectItem value="sql">Readable SQL (.sql)</SelectItem>
                                            <SelectItem value="both"
                                                >Both .dump and .sql</SelectItem
                                            >
                                        </SelectContent>
                                    </Select>
                                    <p class="text-sm text-text-secondary">
                                        Use .dump with pg_restore, or .sql with psql. “Both” keeps
                                        both versions.
                                    </p>
                                    <InputError :message="form.errors.output_format" />
                                </div>
                            </div>

                            <div
                                class="flex justify-end border-t border-default-background-separator pt-4">
                                <PrimaryButton :loading="form.processing" type="submit"
                                    >Save backup settings</PrimaryButton
                                >
                            </div>
                        </form>
                    </Card>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-4">
                            <span class="text-sm font-medium">Backup files</span>
                            <span
                                class="truncate text-xs text-text-secondary"
                                :title="backupDirectory.path">
                                {{ backupDirectory.path }}
                            </span>
                        </div>
                        <Card>
                            <div
                                class="flex items-start gap-3 border-b border-default-background-separator p-4">
                                <FolderOpenIcon
                                    class="mt-0.5 h-5 w-5 shrink-0 text-text-secondary" />
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                        <span class="font-medium">Backup folder</span>
                                        <span
                                            :class="
                                                backupDirectory.exists &&
                                                backupDirectory.readable &&
                                                backupDirectory.writable
                                                    ? 'text-green-600 dark:text-green-400'
                                                    : 'text-red-600 dark:text-red-400'
                                            ">
                                            {{
                                                backupDirectory.exists &&
                                                backupDirectory.readable &&
                                                backupDirectory.writable
                                                    ? 'Ready'
                                                    : 'Unavailable'
                                            }}
                                        </span>
                                    </div>
                                    <p class="mt-1 break-all text-sm text-text-secondary">
                                        {{ backupDirectory.path }}
                                    </p>
                                    <p
                                        v-if="backupDirectory.host_path"
                                        class="mt-1 break-all text-xs text-text-tertiary">
                                        Host mount: {{ backupDirectory.host_path }} →
                                        {{ backupDirectory.container_path }}
                                    </p>
                                    <p class="mt-2 text-sm text-text-secondary">
                                        {{ backupDirectory.message }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="backupFiles.length > 0" class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead
                                        class="border-b border-default-background-separator bg-secondary text-text-secondary">
                                        <tr>
                                            <th class="px-4 py-2.5 font-medium">File</th>
                                            <th class="px-4 py-2.5 font-medium">Modified</th>
                                            <th class="px-4 py-2.5 text-right font-medium">Size</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-default-background-separator">
                                        <tr v-for="file in backupFiles" :key="file.name">
                                            <td class="max-w-0 px-4 py-3">
                                                <div
                                                    class="truncate font-medium"
                                                    :title="file.name">
                                                    {{ file.name }}
                                                </div>
                                            </td>
                                            <td
                                                class="whitespace-nowrap px-4 py-3 text-text-secondary">
                                                {{ formatDate(file.modified_at) }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                {{ formatSize(file.size_bytes) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-else class="p-8 text-center">
                                <FolderOpenIcon class="mx-auto h-8 w-8 text-text-tertiary" />
                                <p class="mt-3 text-sm font-medium">No backup files found</p>
                                <p class="mt-1 text-sm text-text-secondary">
                                    Valid Solidtime .dump and .sql files will appear here.
                                </p>
                            </div>
                        </Card>
                    </div>
                </section>

                <section class="space-y-6">
                    <div>
                        <div class="mb-2 text-sm font-medium">Backup status</div>
                        <Card class="p-5">
                            <template v-if="runs[0]">
                                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                                    <dt class="text-text-secondary">Status</dt>
                                    <dd class="text-right font-medium capitalize">
                                        {{ runs[0].status }}
                                    </dd>
                                    <dt class="text-text-secondary">Started</dt>
                                    <dd class="text-right">{{ formatDate(runs[0].started_at) }}</dd>
                                    <dt class="text-text-secondary">Validated</dt>
                                    <dd class="text-right">
                                        {{ runs[0].validated ? 'Yes' : 'No' }}
                                    </dd>
                                    <dt class="text-text-secondary">File</dt>
                                    <dd class="text-right break-all">
                                        {{ runs[0].filename ?? '—' }}
                                    </dd>
                                    <dt class="text-text-secondary">Size</dt>
                                    <dd class="text-right">{{ formatSize(runs[0].size_bytes) }}</dd>
                                </dl>
                                <p v-if="runs[0].error" class="mt-4 text-sm text-red-400">
                                    {{ runs[0].error }}
                                </p>
                            </template>
                            <p v-else class="text-sm text-text-secondary">
                                No backups have run yet.
                            </p>
                        </Card>
                    </div>

                    <div>
                        <div class="mb-2 text-sm font-medium">Recent runs</div>
                        <Card class="divide-y divide-default-background-separator">
                            <div v-for="run in runs" :key="run.id" class="p-4 text-sm">
                                <div class="flex justify-between gap-4">
                                    <span class="font-medium capitalize">{{ run.status }}</span
                                    ><span class="text-text-secondary">{{
                                        formatDate(run.started_at)
                                    }}</span>
                                </div>
                                <div class="mt-1 text-text-secondary break-all">
                                    {{ run.filename ?? run.error ?? 'No file created' }}
                                </div>
                            </div>
                            <div v-if="runs.length === 0" class="p-4 text-sm text-text-secondary">
                                No backup history yet.
                            </div>
                        </Card>
                    </div>

                    <div>
                        <div class="mb-2 text-sm font-medium">Restore database</div>
                        <Card>
                            <form class="p-5 space-y-4" @submit.prevent="restore">
                                <p class="text-sm text-text-secondary">
                                    Replaces the active database from a PostgreSQL .dump or .sql
                                    file. A safety backup is created first.
                                </p>
                                <label
                                    for="restore-file"
                                    class="flex cursor-pointer flex-col items-center rounded-lg border border-dashed border-border-primary px-5 py-7 text-center hover:bg-secondary">
                                    <DocumentArrowUpIcon class="h-8 w-8 text-text-secondary" />
                                    <span class="mt-3 text-sm font-semibold text-text-primary">{{
                                        restoreFilename
                                    }}</span>
                                    <span class="mt-1 text-xs text-text-secondary"
                                        >PostgreSQL .dump or .sql, up to 512 MB</span
                                    >
                                    <input
                                        id="restore-file"
                                        type="file"
                                        accept=".dump,.sql"
                                        class="sr-only"
                                        @change="selectRestoreFile" />
                                </label>
                                <InputError :message="restoreForm.errors.backup" />
                                <div class="space-y-1.5">
                                    <InputLabel
                                        for="restore-confirmation"
                                        value="Type RESTORE to confirm" />
                                    <TextInput
                                        id="restore-confirmation"
                                        v-model="restoreForm.confirmation"
                                        class="w-full"
                                        autocomplete="off" />
                                    <InputError :message="restoreForm.errors.confirmation" />
                                </div>
                                <div class="flex justify-end">
                                    <PrimaryButton
                                        type="submit"
                                        :loading="restoreForm.processing"
                                        :disabled="
                                            restoreForm.backup === null ||
                                            restoreForm.confirmation !== 'RESTORE'
                                        ">
                                        Restore database
                                    </PrimaryButton>
                                </div>
                            </form>
                        </Card>
                    </div>
                </section>
            </div>
        </MainContainer>
    </AppLayout>
</template>
