const path = require('path');
const webpack = require('webpack');
const VueLoaderPlugin = require('vue-loader').VueLoaderPlugin;
const TerserPlugin = require('terser-webpack-plugin');
const fs = require('fs');

const amdBuild = path.resolve(__dirname, '../amd/build');
const amdSrc = path.resolve(__dirname, '../amd/src');

/**
 * Mirrors the build output into amd/src (Moodle expects both), renaming app-lazy.min.js to app-lazy.js.
 */
class CopyToAmdSrcPlugin {
    apply(compiler) {
        compiler.hooks.beforeRun.tap('CopyToAmdSrcPlugin', () => {
            fs.rmSync(path.join(amdSrc, 'app-lazy.js'), { force: true });
            fs.rmSync(path.join(amdBuild, 'app-lazy.min.js'), { force: true });
        });
        compiler.hooks.afterEmit.tap('CopyToAmdSrcPlugin', () => {
            fs.mkdirSync(amdSrc, { recursive: true });
            for (const file of fs.readdirSync(amdBuild)) {
                const target = file === 'app-lazy.min.js' ? 'app-lazy.js' : file;
                fs.copyFileSync(path.join(amdBuild, file), path.join(amdSrc, target));
            }
        });
    }
}

// const isDevServer = process.argv.find(v => v.includes('webpack-dev-server'));

module.exports = (env, options) => {

    exports = {
        entry: './src/main.js',
        output: {
            path: path.resolve(__dirname, '../amd/build'),
            publicPath: '/dist/',
            filename: 'app-lazy.min.js',
            chunkFilename: "[id].app-lazy.min.js?v=[contenthash]",
            libraryTarget: 'amd',
        },
        module: {
            rules: [
                {
                    test: /\.css$/,
                    use: [
                        'vue-style-loader',
                        { loader: 'css-loader', options: { esModule: false } }
                    ],
                },
                {
                    test: /\.vue$/,
                    loader: 'vue-loader',
                },
                {
                    test: /\.js$/,
                    loader: 'babel-loader',
                    exclude: /node_modules/
                },
                /*{
                    test: /\.tsx?$/,
                    loader: "ts-loader",
                    exclude: /node_modules/,
                    options: {
                        // Tell to ts-loader: if you check .vue file extension, handle it like a ts file
                        appendTsSuffixTo: [/\.vue$/]
                    }
                }*/
            ]
        },
        resolve: {
            alias: {
                'vue$': 'vue/dist/vue.runtime.esm.js',
                '@': path.resolve(__dirname, "./src/"),
            },
            extensions: ['*', '.tsx', '.ts', '.js', '.vue', '.json']
        },
        devServer: {
            historyApiFallback: true,
            client: { overlay: true },
            headers: {
                'Access-Control-Allow-Origin': '*'
            },
            allowedHosts: 'all',
            server: 'https',
            port: 8080,
            hot: true,
        },
        performance: {
            hints: false
        },
        // vue-loader 15 imports a default export from style blocks that only CSS modules use.
        ignoreWarnings: [/export 'default' \(imported as 'style0'\) was not found/],
        devtool: 'source-map', // '#eval-source-map',
        plugins: [
            new VueLoaderPlugin(),
            new CopyToAmdSrcPlugin(),
        ],
        watchOptions: {
            ignored: /node_modules/
        },
        externals: {
            'core/ajax': {
                amd: 'core/ajax'
            },
            'core/str': {
                amd: 'core/str'
            },
            'core/modal_factory': {
                amd: 'core/modal_factory'
            },
            'core/modal_events': {
                amd: 'core/modal_events'
            },
            'core/fragment': {
                amd: 'core/fragment'
            },
            'core/yui': {
                amd: 'core/yui'
            },
            'core/localstorage': {
                amd: 'core/localstorage'
            },
            'core/notification': {
                amd: 'core/notification'
            },
            'jquery': {
                amd: 'jquery'
            },
            'jqueryui': {
                amd: 'jqueryui'
            }
        }
    };

    if (options.mode === 'production') {
        exports.devtool = false;
        // http://vue-loader.vuejs.org/en/workflow/production.html
        exports.plugins = (exports.plugins || []).concat([
            new webpack.DefinePlugin({
                'process.env': {
                    NODE_ENV: '"production"'
                }
            }),
        ]);
        exports.optimization = {
            minimizer: [
                new TerserPlugin({
                    parallel: true,
                    terserOptions: {
                        // https://github.com/webpack-contrib/terser-webpack-plugin#terseroptions
                    }
                }),
            ]
        };
    }

    return exports;
};

