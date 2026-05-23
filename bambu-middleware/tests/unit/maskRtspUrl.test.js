const { maskRtspUrl } = require('../../src/services/camera.service');

describe('maskRtspUrl', () => {
  it('masks username and password in an RTSP URL', () => {
    const masked = maskRtspUrl('rtsp://camera-user:secret-pass@example.host:554/stream1');

    expect(masked).toBe('rtsp://***@example.host:554/stream1');
    expect(masked).not.toContain('camera-user');
    expect(masked).not.toContain('secret-pass');
  });

  it('masks credentials inside an FFmpeg command string', () => {
    const command =
      'ffmpeg -i rtsp://admin:token123@camera.example:554/stream1 -f mjpeg pipe:1';
    const masked = maskRtspUrl(command);

    expect(masked).toContain('rtsp://***@camera.example:554/stream1');
    expect(masked).not.toContain('admin');
    expect(masked).not.toContain('token123');
  });

  it('leaves URLs without credentials unchanged', () => {
    const url = 'rtsp://camera.example:554/stream1';

    expect(maskRtspUrl(url)).toBe(url);
  });

  it('returns non-string values unchanged', () => {
    expect(maskRtspUrl(null)).toBe(null);
    expect(maskRtspUrl('')).toBe('');
  });
});
