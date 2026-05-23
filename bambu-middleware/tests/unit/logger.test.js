function loadLoggerWithLevel(logLevel) {
  jest.resetModules();
  jest.doMock('../../src/config/config', () => ({
    logLevel
  }));
  jest.unmock('../../src/utils/logger');
  return require('../../src/utils/logger');
}

describe('logger utility', () => {
  afterEach(() => {
    jest.restoreAllMocks();
  });

  it('writes INFO logs to stdout with ANSI color and formatted message', () => {
    const stdoutSpy = jest.spyOn(process.stdout, 'write').mockImplementation(() => true);
    const logger = loadLoggerWithLevel('DEBUG');

    logger.info('info message', { source: 'test' });

    expect(stdoutSpy).toHaveBeenCalledTimes(1);
    const output = stdoutSpy.mock.calls[0][0];
    expect(output).toContain('\x1b[36m[INFO]\x1b[0m');
    expect(output).toContain('info message');
    expect(output).toContain('{"source":"test"}');
  });

  it('writes WARN logs to stdout with ANSI color and formatted message', () => {
    const stdoutSpy = jest.spyOn(process.stdout, 'write').mockImplementation(() => true);
    const logger = loadLoggerWithLevel('DEBUG');

    logger.warn('warn message');

    expect(stdoutSpy).toHaveBeenCalledTimes(1);
    const output = stdoutSpy.mock.calls[0][0];
    expect(output).toContain('\x1b[33m[WARN]\x1b[0m');
    expect(output).toContain('warn message');
  });

  it('writes DEBUG logs to stdout with ANSI color and formatted message', () => {
    const stdoutSpy = jest.spyOn(process.stdout, 'write').mockImplementation(() => true);
    const logger = loadLoggerWithLevel('DEBUG');

    logger.debug('debug message');

    expect(stdoutSpy).toHaveBeenCalledTimes(1);
    const output = stdoutSpy.mock.calls[0][0];
    expect(output).toContain('\x1b[90m[DEBUG]\x1b[0m');
    expect(output).toContain('debug message');
  });

  it('writes ERROR logs to stderr', () => {
    const stdoutSpy = jest.spyOn(process.stdout, 'write').mockImplementation(() => true);
    const stderrSpy = jest.spyOn(process.stderr, 'write').mockImplementation(() => true);
    const logger = loadLoggerWithLevel('DEBUG');

    logger.error('error message');

    expect(stderrSpy).toHaveBeenCalledTimes(1);
    expect(stdoutSpy).not.toHaveBeenCalled();
    const output = stderrSpy.mock.calls[0][0];
    expect(output).toContain('\x1b[31m[ERROR]\x1b[0m');
    expect(output).toContain('error message');
  });

  it('handles unserializable meta objects safely', () => {
    const stdoutSpy = jest.spyOn(process.stdout, 'write').mockImplementation(() => true);
    const logger = loadLoggerWithLevel('DEBUG');
    const circularMeta = {};
    circularMeta.self = circularMeta;

    logger.info('meta test', circularMeta);

    expect(stdoutSpy).toHaveBeenCalledTimes(1);
    const output = stdoutSpy.mock.calls[0][0];
    expect(output).toContain('meta test');
    expect(output).toContain('[unserializable-meta]');
  });
});
