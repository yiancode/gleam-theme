interface FriendStripState {
  image: string;
  caption: string;
  openImage(url: string, caption: string): void;
  close(): void;
}

/**
 * Footer link bar. Image URLs (Pix stored WeChat / 公众号 QR files
 * in sf_link) open an overlay instead of navigating. Pix's own JS does not
 * bind Fancybox on those anchors; the lightbox is the interaction the site
 * used for those image hrefs.
 */
export function createFriendStrip(): FriendStripState {
  return {
    image: '',
    caption: '',

    openImage(url: string, caption: string): void {
      this.image = url;
      this.caption = caption;
    },

    close(): void {
      this.image = '';
      this.caption = '';
    },
  };
}
