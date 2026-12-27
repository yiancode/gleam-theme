import { ajax } from '../lib/api';

interface GalleryItem {
  uploadId?: number;
  id: number;
  src: string;
  thumb: string;
  alt: string;
  w: number;
  h: number;
}

interface Topic {
  slug: string;
  name: string;
}

interface PushResponse {
  topic: string;
  id: number;
  html: string;
}

type MomentFormat = 'text' | 'image' | 'video' | 'audio' | 'card';

interface WpMediaAttachment {
  id: number;
  url: string;
  alt?: string;
  width?: number;
  height?: number;
  sizes?: { thumbnail?: { url?: string } };
}

interface WpMediaSelection {
  toJSON(): WpMediaAttachment[];
}

interface WpMediaFrame {
  on(event: string, handler: () => void): void;
  open(): void;
  state(): { get(key: 'selection'): WpMediaSelection };
}

interface WpMediaApi {
  (config: Record<string, unknown>): WpMediaFrame;
}

interface MomentFormState {
  open: boolean;
  mediaOpen: boolean;
  title: string;
  content: string;
  topic: string;
  topicLabel: string;
  format: MomentFormat;
  gallery: GalleryItem[];
  topics: Topic[];
  embedUrl: string;
  location: string;
  showLocation: boolean;
  readonly formatLabel: string;
  uploading: boolean;
  submitting: boolean;
  error: string;
  readonly maxGallery: number;
  readonly minLength: number;
  readonly maxLength: number;
  readonly canUpload: boolean;
  readonly adminUrl: string;
  readonly logoutUrl: string;
  readonly embedPlaceholder: string;
  init(): void;
  toggle(): void;
  openForm(): void;
  closeForm(): void;
  setFormat(next: MomentFormat): void;
  onFiles(event: Event): Promise<void>;
  removeImage(index: number): void;
  openMediaLibrary(): void;
  insertCdnUrl(): void;
  insertEmoji(): void;
  promptLocation(): void;
  submit(): Promise<void>;
  reset(): void;
}

const EMBED_PLACEHOLDERS: Record<MomentFormat, string> = {
  text: '',
  image: '',
  video: '粘贴 B 站 / YouTube 视频链接',
  audio: '粘贴网易云 / QQ 音乐 / 酷狗 链接',
  card: '粘贴网页 URL，将抓取标题与封面',
};

export function createMomentForm(): MomentFormState {
  const dataset = document.querySelector<HTMLElement>('[data-moment-config]')?.dataset ?? {};
  const topicsRaw = typeof dataset.topics === 'string' ? dataset.topics : '[]';
  let topics: Topic[] = [];
  try {
    topics = JSON.parse(topicsRaw) as Topic[];
  } catch {
    topics = [];
  }

  const defaultTopic = topics.find((term) => term.slug === dataset.defaultTopic);
  return {
    open: false,
    mediaOpen: false,
    title: '',
    content: '',
    topic: defaultTopic?.slug ?? '',
    topicLabel: defaultTopic ? '#' + defaultTopic.name : '',
    format: 'text',
    gallery: [],
    topics,
    embedUrl: '',
    location: '',
    showLocation: false,
    get formatLabel(): string {
      return { text: '纯文字', image: '图片 · ' + this.gallery.length + ' 张', audio: '音乐', video: '视频', card: '链接卡片' }[this.format];
    },
    uploading: false,
    submitting: false,
    error: '',
    maxGallery: Number(dataset.maxGallery ?? '9') || 9,
    minLength: Number(dataset.minLength ?? '6') || 6,
    maxLength: Number(dataset.maxLength ?? '2000') || 2000,
    canUpload: dataset.canUpload === '1',
    adminUrl: typeof dataset.adminUrl === 'string' ? dataset.adminUrl : '',
    logoutUrl: typeof dataset.logoutUrl === 'string' ? dataset.logoutUrl : '',
    get embedPlaceholder(): string {
      return EMBED_PLACEHOLDERS[this.format];
    },

    init(): void {
      document.addEventListener('doip:open-form', () => this.openForm());
    },

    toggle(): void {
      this.open ? this.closeForm() : this.openForm();
    },

    openForm(): void {
      this.open = true;
      this.error = '';
    },

    closeForm(): void {
      this.open = false;
    },

    setFormat(next: MomentFormat): void {
      if (this.uploading || this.submitting || this.format === next) return;
      if ((this.gallery.length || this.embedUrl.trim()) &&
          !window.confirm('切换类型会移除已选择的图片或链接。保留正文并继续吗？')) return;
      this.gallery = [];
      this.embedUrl = '';
      this.error = '';
      this.format = next;
    },

    async onFiles(event: Event): Promise<void> {
      const input = event.target as HTMLInputElement;
      const files = input.files ? Array.from(input.files) : [];
      if (!files.length || this.uploading || this.submitting) return;
      this.setFormat('image');
      if (this.format !== 'image') { input.value = ''; return; }
      if (files.length + this.gallery.length > this.maxGallery) {
        this.error = '最多选择 ' + this.maxGallery + ' 张图片';
        input.value = '';
        return;
      }

      this.error = '';
      this.uploading = true;
      try {
        const remaining = this.maxGallery - this.gallery.length;
        const batch = files.slice(0, Math.max(0, remaining));
        for (const file of batch) {
          const item = await ajax<GalleryItem>('doip_upload_image', { file });
          this.gallery.push({ ...item, uploadId: item.id });
        }
        if (this.gallery.length > 0) {
          this.format = 'image';
        }
      } catch (err) {
        this.error = err instanceof Error ? err.message : '上传失败';
      } finally {
        this.uploading = false;
        input.value = '';
      }
    },

    removeImage(index: number): void {
      this.gallery = this.gallery.filter((_, i) => i !== index);
      if (!this.gallery.length && !this.uploading) this.format = 'text';
    },

    openMediaLibrary(): void {
      const wp = (window as unknown as { wp?: { media?: WpMediaApi } }).wp;
      if (!wp?.media) {
        this.error = '媒体库未就绪';
        return;
      }
      const frame = wp.media({
        title: '选择图片',
        multiple: true,
        library: { type: 'image' },
      });
      frame.on('select', () => {
        this.setFormat('image');
        if (this.format !== 'image' || this.uploading || this.submitting) return;
        const items = frame.state().get('selection').toJSON();
        const remaining = this.maxGallery - this.gallery.length;
        if (items.length > remaining) { this.error = '最多选择 ' + this.maxGallery + ' 张图片'; return; }
        const batch = items;
        for (const att of batch) {
          this.gallery.push({
            id: att.id,
            src: att.url,
            thumb: att.sizes?.thumbnail?.url ?? att.url,
            alt: att.alt ?? '',
            w: att.width ?? 0,
            h: att.height ?? 0,
          });
        }
        if (this.gallery.length > 0) {
          this.format = 'image';
        }
      });
      frame.on('close', () => { this.mediaOpen = false; });
      this.mediaOpen = true;
      frame.open();
    },

    insertCdnUrl(): void {
      const url = window.prompt('粘贴图床图片地址（支持多条，每行一条）');
      if (!url) return;
      const lines = url
        .split(/\r?\n/)
        .map((s) => s.trim())
        .filter((s) => /^https?:\/\//i.test(s));
      if (lines.length === 0) {
        this.error = '没有有效的图片链接';
        return;
      }
      this.setFormat('image');
      if (this.format !== 'image' || this.uploading || this.submitting) return;
      const remaining = this.maxGallery - this.gallery.length;
      if (lines.length > remaining) { this.error = '最多选择 ' + this.maxGallery + ' 张图片'; return; }
      for (const src of lines) {
        this.gallery.push({
          id: 0,
          src,
          thumb: src,
          alt: '',
          w: 0,
          h: 0,
        });
      }
      if (this.gallery.length > 0) {
        this.format = 'image';
      }
    },

    insertEmoji(): void {
      const choice = window.prompt('输入要插入的表情或字符');
      if (!choice) return;
      this.content = `${this.content}${choice}`;
    },

    promptLocation(): void {
      const next = window.prompt('输入位置，勾选后才会公开显示', this.location);
      if (next === null) return;
      this.location = next.trim();
      this.showLocation = false;
    },

    async submit(): Promise<void> {
      if (this.submitting || this.uploading) return;
      if (this.format === 'image' && !this.gallery.length) {
        this.error = '请选择图片，或改发文字';
        return;
      }
      if (['audio', 'video', 'card'].includes(this.format) && !/^https?:\/\/[^\s/]+/i.test(this.embedUrl.trim())) {
        this.error = '请填写有效的媒体链接';
        return;
      }
      const length = [...this.content.trim()].length;
      if (length < this.minLength) {
        this.error = `至少写 ${this.minLength} 个字`;
        return;
      }
      if (length > this.maxLength) {
        this.error = `不超过 ${this.maxLength} 个字`;
        return;
      }

      this.submitting = true;
      this.error = '';
      try {
        const payload: Record<string, unknown> = {
          title: this.title,
          content: this.content,
          format: this.format,
          show_location: this.showLocation ? 1 : 0,
          topic: this.topic,
          location: this.location,
        };
        if (this.gallery.length > 0) {
          payload.gallery = this.gallery.map((item) => ({
            uploadId: item.uploadId,
            src: item.src,
            thumb: item.thumb,
            alt: item.alt,
            w: item.w,
            h: item.h,
          }));
        }
        if (this.embedUrl !== '' && (this.format === 'video' || this.format === 'audio' || this.format === 'card')) {
          payload.embed = this.embedUrl;
        }
        const response = await ajax<PushResponse>('doip_moment_push', payload);
        document.dispatchEvent(
          new CustomEvent<PushResponse>('doip:moment-created', { detail: response }),
        );
        document.dispatchEvent(new CustomEvent('doip:toast', { detail: '动态已公开发布' }));
        this.reset();
        this.closeForm();
      } catch (err) {
        this.error = err instanceof Error ? err.message : '发布失败';
      } finally {
        this.submitting = false;
      }
    },

    reset(): void {
      this.title = '';
      this.content = '';
      this.topic = defaultTopic?.slug ?? '';
      this.topicLabel = defaultTopic ? '#' + defaultTopic.name : '';
      this.showLocation = false;
      this.format = 'text';
      this.gallery = [];
      this.embedUrl = '';
      this.location = '';
      this.error = '';
    },
  };
}
