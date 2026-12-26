type SearchPostType = 'post' | 'moment';

const TYPE_LABELS: Record<SearchPostType, string> = {
  post: '文章',
  moment: '动态',
};

export interface SearchModalState {
  open: boolean;
  query: string;
  type: SearchPostType;
  readonly typeLabel: string;
  init(): void;
  openModal(): void;
  close(): void;
  setType(next: SearchPostType): void;
}

/** Native GET form uses the WordPress home URL, including any subdirectory. */
export function createSearchModal(): SearchModalState {
  return {
    open: false,
    query: '',
    type: 'post',

    get typeLabel(): string {
      return TYPE_LABELS[this.type];
    },

    init(): void {
      document.addEventListener('doip:open-search', () => this.openModal());
    },

    openModal(): void {
      this.open = true;
    },

    close(): void {
      this.open = false;
    },

    setType(next: SearchPostType): void {
      this.type = next;
    },
  };
}
