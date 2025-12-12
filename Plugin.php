<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * 粘贴自动下载远程附件
 * 
 * @package RemoteDownload
 * @author 染念(dyedd)
 * @version 1.4.1
 * @link http://dyedd.cn
 */
class RemoteDownload_Plugin implements Typecho_Plugin_Interface {
	/**
     * 激活插件方法,如果激活失败,直接抛出异常
     * 
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
	public static function activate() {
		//下载远程图片
		Typecho_Plugin::factory('admin/write-post.php')->bottom = array('RemoteDownload_Plugin', 'remoteDownload');
		Typecho_Plugin::factory('admin/write-page.php')->bottom = array('RemoteDownload_Plugin', 'remoteDownload');
		Helper::addRoute("route_remote","/remote","RemoteDownload_Action",'action');
		return "插件已开启，请进行配置";
	}
	/**
     * 获取插件配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form 配置面板
     * @return void
     */
	public static function config(Typecho_Widget_Helper_Form $form) {
	    $enableDownload = new Typecho_Widget_Helper_Form_Element_Radio(
            'enableDownload',
            array('1' => _t('启用'), '0' => _t('禁用')),
            '0', _t('ctrl附加键设置'),
            _t('是否开启按住ctrl键才进行粘贴功能？')
        );
        $form->addInput($enableDownload);
        $imgType = new Typecho_Widget_Helper_Form_Element_Text('imgType', NULL, 'jpg|png|gif|bmp|jpeg', _t('处理的类型'), _t('默认：jpg|png|gif|bmp|jpeg<br>最后不要带|'));
        $form->addInput($imgType);  
	}
	/**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     * 
     * @static
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
	public static function deactivate() {
	    Helper::removeRoute("route_remote");
		return "已移除";
	}
	/**
     * 个人用户的配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form
     * @return void
     */
	public static function personalConfig(Typecho_Widget_Helper_Form $form) {
	}
	/**
     * 下载保存远程图片
     * 
     * @access public
     * @param array $post 数据结构体
     * @return array
     */
	public static function remoteDownload($post) {
		Typecho_Widget::widget('Widget_Options')->to($options);
		?>
		<script>
		// 粘贴文件上传
		$(document).ready(function () {
		    function base64ToFile(base64, filename, contentType) {
                 let arr = base64.split(',')  //去掉base64格式图片的头部
                 let bstr = atob(arr[1])   //atob()方法将数据解码
                 let leng = bstr.length
                 let u8arr = new Uint8Array(leng)
                 while(leng--){
                    u8arr[leng] =  bstr.charCodeAt(leng) //返回指定位置的字符的 Unicode 编码
                 }
                 return new File([u8arr], filename, {type:contentType}) 
            }
			function getBase64ByURL (imgUrl) {
				return new Promise(resolve => {
        	        $.ajax({
                        url:  window.location.protocol + '//' + window.location.host + '/remote?url='+imgUrl,
                        type: 'GET',
                        success: function(response) {
                            resolve({ data: JSON.parse(response) });
                        },
                        error: function(xhr, status, error) {
                            reject(error);
                        }
                    });
				}
				);
			};
			// 上传URL
			let uploadUrl = '<?php Helper::security()->index('/action/upload'); ?>';
			// 处理有特定的 CID 的情况
			const cid = $('input[name="cid"]').val();
			if (cid) {
				uploadUrl += '&cid=' + cid;
			}
			// 上传文件函数
			function CustomuploadFile(file, index,fileName) {
			    file = file.replace(/http:\/\//i,'https://');
				// 设置附件栏信息
				// 先切到附件栏
				$('#tab-files-btn').click();
				// 更新附件的上传提示
				const fileInfo = {
					id: index,
					            name: fileName
				}
				fileUploadStart(fileInfo);
				getBase64ByURL(file).then(res=> {
					// 是时候展示真正的上传了
					const formData = new FormData();
					formData.append('name', fileName);
					console.log(res.data)
					const myfile = base64ToFile(res.data.base64,res.data.type,fileName);
					formData.append('file', myfile,fileName);
					$.ajax( {
						method: 'post',
						            url: uploadUrl,
						            data: formData,
						            contentType: false,
						            processData: false,
						            success: function (data) {
							const url = data[0], title = data[1].title;
                            const txt = `图片${title}上传中...`
                            $("#text").val($("#text").val().replace(txt,url))
							// 触发输入框更新事件，把状态压人栈中，解决预览不更新的问题
							$("#text").trigger('paste');
							// 附件上传的UI更新
							fileUploadComplete(index, url, data[1]);
						}
						,
						            error: function (error) {
                            const txt = `图片${title}上传中...`
                            $("#text").val($("#text").val().replace(txt,'图片上传错误'))
							// 触发输入框更新事件，把状态压人栈中，解决预览不更新的问题
							$("#text").trigger('paste');
							// 附件上传的 UI 更新
							fileUploadError(fileInfo);
						}
					}
					);
				}
				)
			}
			
			<?php $config = Typecho_Widget::widget('Widget_Options')->plugin('RemoteDownload');?>
			<?php if($config->enableDownload == '1'):?>
    			let isCtrlPressed = false;
                document.addEventListener('keydown', function (event) {
                    if (event.ctrlKey) {
                        isCtrlPressed = true;
                    }
                });
                document.addEventListener('keyup', function (event) {
                    if (event.key === "Control") {
                        isCtrlPressed = false;
                    }
                });
			<?php endif;?>
			// 监听输入框粘贴事件
			document.getElementsByTagName('textarea')[0].addEventListener('paste', function (e) {
			    <?php if($config->enableDownload == '1'):?>
			        if(isCtrlPressed == false) return;
			    <?php endif;?>
                e.preventDefault();
                let clipboardData = e.clipboardData.getData('text');
                const regex = /https?:\/\/.*?\.((?:<?php echo $config->imgType;?>))/gm;
                let m;
                const url = window.location.host;
                const matches = [...clipboardData.matchAll(regex)]
                console.log(matches)
                for (const m of matches) {
                    if (m[0].indexOf(url) == -1) {
                        // 生成一段随机的字符串作为 key
        			    const index = Math.random().toString(10).substr(2, 5) + '-' + Math.random().toString(36).substr(2);
        			    const fileName = index + '.'+ m[1]
                        // if(m[0].indexOf("![") >= 0) {
                        //     console.log(m[0],m[1])
                        //     clipboardData = clipboardData.replace(m[1],`图片${fileName}上传中...`)
                        //     CustomuploadFile(m[1],index,fileName);
                        // }else{
                        //     clipboardData = clipboardData.replace(m[0],`图片${fileName}上传中...`)
                        //     CustomuploadFile(m[0],index,fileName);
                        // }
                        clipboardData = clipboardData.replace(m[0],`图片${fileName}上传中...`)
                        CustomuploadFile(m[0],index,fileName);
                    }
                }
             
                let tc = document.querySelector("#text");
                tc.focus();
                const start = (tc.value.substring(0,tc.selectionStart)+clipboardData).length;
                if(tc.selectionStart != tc.selectionEnd){
                    tc.value = tc.value.substring(0,tc.selectionStart)+clipboardData+tc.value.substring(tc.selectionEnd)
                }else{
                  tc.value = tc.value.substring(0,tc.selectionStart)+clipboardData+tc.value.substring(tc.selectionStart); 
                }
                // 重新设置光标位置
                tc.selectionEnd =tc.selectionStart = start 
                
			}
			);
			// 更新附件数量显示
			function updateAttacmentNumber () {
				var btn = $('#tab-files-btn'),
				            balloon = $('.balloon', btn),
				            count = $('#file-list li .insert').length;
				if (count > 0) {
					if (!balloon.length) {
						btn.html($.trim(btn.html()) + ' ');
						balloon = $('<span class="balloon"></span>').appendTo(btn);
					}
					balloon.html(count);
				} else if (0 == count && balloon.length > 0) {
					balloon.remove();
				}
			}
			// 开始上传文件的提示
			function fileUploadStart (file) {
				$('<li id="' + file.id + '" class="loading">'
				            + file.name + '</li>').appendTo('#file-list');
			}
			// 上传完毕的操作
			var completeFile = null;
			function fileUploadComplete (id, url, data) {
				var li = $('#' + id).removeClass('loading').data('cid', data.cid)
				            .data('url', data.url)
				            .data('image', data.isImage)
				            .html('<input type="hidden" name="attachment[]" value="' + data.cid + '" />'
				                + '<a class="insert" target="_blank" href="###" title="<?php _e('点击插入文件'); ?>">' + data.title + '</a><div class="info">' + data.bytes
				                + ' <a class="file" target="_blank" href="<?php $options->adminUrl('media.php'); ?>?cid='
				                + data.cid + '" title="<?php _e('编辑'); ?>"><i class="i-edit"></i></a>'
				                + ' <a class="delete" href="###" title="<?php _e('删除'); ?>"><i class="i-delete"></i></a></div>')
				            .effect('highlight', 1000);
				attachInsertEvent(li);
				attachDeleteEvent(li);
				updateAttacmentNumber();
				if (!completeFile) {
					completeFile = data;
				}
			}
			// 增加插入事件
			function attachInsertEvent (el) {
				$('.insert', el).click(function () {
					var t = $(this), p = t.parents('li');
					Typecho.insertFileToEditor(t.text(), p.data('url'), p.data('image'));
					return false;
				}
				);
			}
			// 增加删除事件
			function attachDeleteEvent (el) {
				var file = $('a.insert', el).text();
				$('.delete', el).click(function () {
					if (confirm('<?php _e('确认要删除文件 %s 吗?'); ?>'.replace('%s', file))) {
						var cid = $(this).parents('li').data('cid');
						$.post('<?php Helper::security()->index('/action/contents-attachment-edit'); ?>', {
							'do' : 'delete', 'cid' : cid
						}
						,
						                    function () {
							$(el).fadeOut(function () {
								$(this).remove();
								updateAttacmentNumber();
							}
							);
						}
						);
					}
					return false;
				}
				);
			}
			// 错误处理，相比原来的函数，做了一些微小的改造
			function fileUploadError (file) {
				var word;
				word = '<?php _e('上传出现错误'); ?>';
				var fileError = '<?php _e('%s 上传失败'); ?>'.replace('%s', file.name),
				            li, exist = $('#' + file.id);
				if (exist.length > 0) {
					li = exist.removeClass('loading').html(fileError);
				} else {
					li = $('<li>' + fileError + '<br />' + word + '</li>').appendTo('#file-list');
				}
				li.effect('highlight', {
					color : '#FBC2C4'
				}
				, 2000, function () {
					$(this).remove();
				}
				);
			}
		}
		)
		</script>
		<?php
	}
}