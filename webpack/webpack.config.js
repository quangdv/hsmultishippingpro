const path = require('path');
const fs = require('fs');
const webpack = require('webpack');

const mode_type = 'production';
const license_banner = `/**
 * Multi Shipping Pro for PrestaShop 1.7, 8 & 9
 *
 * @author    PrestaMonster
 * @copyright PrestaMonster
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */
`;

class LicenseBannerPlugin {
  apply(compiler) {
    compiler.hooks.thisCompilation.tap('LicenseBannerPlugin', (compilation) => {
      compilation.hooks.processAssets.tap(
        {
          name: 'LicenseBannerPlugin',
          stage: webpack.Compilation.PROCESS_ASSETS_STAGE_REPORT,
        },
        (assets) => {
          for (const filename of Object.keys(assets)) {
            if (!filename.endsWith('.js')) {
              continue;
            }
            const source = compilation.getAsset(filename).source.source().toString();
            if (!source.includes('@license')) {
              compilation.updateAsset(
                filename,
                new webpack.sources.RawSource(license_banner + source)
              );
            }
          }
        }
      );
    });
  }
}

class SyncToViewsJsPlugin {
  apply(compiler) {
    compiler.hooks.afterEmit.tap('SyncToViewsJsPlugin', (compilation) => {
      const dest_dir = path.resolve(__dirname, '../src/hsmultishippingpro/views/js');
      for (const filename of Object.keys(compilation.assets)) {
        if (!filename.endsWith('.js')) {
          continue;
        }
        const src_path = path.resolve(__dirname, 'build/js', filename);
        const dest_path = path.resolve(dest_dir, filename);
        try {
          if (fs.existsSync(dest_path)) {
            const src_stat = fs.statSync(src_path);
            const dest_stat = fs.statSync(dest_path);
            if (src_stat.ino && dest_stat.ino && src_stat.ino === dest_stat.ino) {
              continue;
            }
          }
          fs.copyFileSync(src_path, dest_path);
        } catch (err) {
          console.error('[SyncToViewsJsPlugin] Failed to sync ' + filename + ':', err);
        }
      }
    });
  }
}

module.exports = {
  mode: mode_type,
  entry: {
    'front.js': path.resolve(__dirname, 'dev/js/main.js'),
  },
  output: {
    filename: '[name]',
    path: path.resolve(__dirname, 'build/js'),
  },
  plugins: [
    new LicenseBannerPlugin(),
    new SyncToViewsJsPlugin(),
  ],
};
