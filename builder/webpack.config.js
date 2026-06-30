const path = require('path');
// const HtmlWebpackPlugin = require('html-webpack-plugin');
const CopyPlugin = require("copy-webpack-plugin");
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const { CleanWebpackPlugin } = require('clean-webpack-plugin');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
const TerserPlugin = require('terser-webpack-plugin');

var config = {
	entry: './scripts/index.js',

	output: {
		filename: './bundle.js',
		path: path.resolve(__dirname, '../dist'),
		assetModuleFilename: 'files/[hash][ext][query]',
	},

	target: 'web',
	devtool: 'inline-source-map',
	optimization: {
		minimizer: [
			new CssMinimizerPlugin(),
			new TerserPlugin({
				terserOptions: {
					format: {
						comments: false,
					},
				},
				extractComments: false,
			})
			],
		minimize: true,
	},

	resolve: {
		alias: {
			'jquery': 'jquery/dist/jquery.slim.js',
			'select2': 'select2/dist/js/select2.min.js',
		}
	},

	devServer: {
		static: {
			directory: path.join(__dirname, '../dist'),
		},
		compress: true,
		port: 9000,
	},

	module: {
		rules: [
		{
			test: /\.js$/,
			exclude: /node_module/,
			use: 'babel-loader',
		},
		{
			test: /\.(s?css)$/,
			use: [
			{
				loader: MiniCssExtractPlugin.loader,
				options: {
					publicPath: '',
				},
			},
			'css-loader',
			'postcss-loader',
			'sass-loader',
			],
		},
		{
			test: /\.(png|ico|jpe?g|svg|eot|woff|woff2|ttf|otf)$/i,
			type: "asset",
		},
		],
	},

	plugins: [
		new CleanWebpackPlugin(),
			// new HtmlWebpackPlugin({
			//     template: './index.html',
			//     minify: {
			//         removeAttributeQuotes: true,
			//         collapseWhitespace: true,
			//         removeComments: true,
			//     },
			// }),
		new CopyPlugin({
			patterns: [
				{ from: "node_modules/select2/dist/css/select2.min.css", to: "select2" },
				{ from: "node_modules/select2/dist/js/select2.min.js", to: "select2" },
				{ from: "scripts/back.js", to: "" },
				],
		}),
		new MiniCssExtractPlugin({
			filename: 'bundle.css',
		}),
		]
};

module.exports = (env,argv) => {
	if (argv.mode === 'production') {
		config.devtool = 'source-map';
	}
	return config;
};

