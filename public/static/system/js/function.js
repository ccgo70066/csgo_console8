function dayController(elem, laydate, formatType="yyyy-MM-dd HH:mm:ss", timeType="datetime") {

    laydate.render({
        elem: elem, //指定元素
        range: true,
        trigger: 'click', //采用click弹出
        format: formatType,
        type: timeType,
        value: '',
        change: function(value, date, endDate) {
            var hours = endDate.hours;
            var minutes = endDate.minutes;
            var seconds = endDate.seconds;
            if (hours == "0" && minutes == "0" && seconds == "0"){
                $(".layui-laydate-footer [lay-type='datetime'].laydate-btns-time").click();
                // 改变结束时间默认值
                $(".laydate-main-list-1 .layui-laydate-content li ol li:last-child").click();
                $(".layui-laydate-footer [lay-type='date'].laydate-btns-time").click();
            }
        },
        extrabtns: [
            {
                id: 'today',
                text: '今天',
                range: [new Date(new Date().setHours(0,0,0,0)),new Date(new Date().setHours(23,59,59,99))],
            },
            {
                id: 'yesterday',
                text: '昨天',
                range:[new Date(new Date(new Date().setDate(new Date().getDate()-1)).setHours(0,0,0,0)),new Date(new Date(new Date().setDate(new Date().getDate()-1)).setHours(23,59,59,99))]
            },
            {
                id: 'lastday-7',
                text: '近7天',
                range:[new Date(new Date(new Date().setDate(new Date().getDate()-7)).setHours(0,0,0,0)),new Date(new Date(new Date().setDate(new Date().getDate()-1)).setHours(23,59,59,99))]
            },
            {
                id: 'lastday-30',
                text: '近30天',
                range:[new Date(new Date(new Date().setDate(new Date().getDate()-30)).setHours(0,0,0,0)),new Date(new Date(new Date().setDate(new Date().getDate()-1)).setHours(23,59,59,99))]
            }
        ],
    });
}

//按ESC关闭弹窗
$(document).ready(function (){ }).keydown(
    function (e) {
        if (e.which === 27) {
            layui.layer.closeAll();
        }
    }
);

//table重新加载
function layuiTableReload(layTable = 'lay-tableList') {
    var where = $('.layui-form').parent().serializeArray();
    var data = {};
    $(where).each(function (index, obj){
        if (obj.value !== '') {
            data[obj.name] = obj.value;
        }
    });
    layui.table.reload(layTable,{
        page: {
            curr: 1 //重新从第 1 页开始
        },
        where:data
    }, true);
}

//操作菜单加载
function reloadOptionMenu() {
    $(function () {
        layui.use(['jquery'], function () {
            $('body').on('click', '.dropdown-btn', function (e, value, row, index) {
                var list = $(this).next(".dropdown-menu");
                e.stopPropagation(); // 阻止事件冒泡
                //当前行距离table下分页div的距离，防止操作列被遮盖隐藏
                var tableBottom = $('.layui-table-box').offset().top + $('.layui-table-box').outerHeight();
                var buttonBottom = $(this).offset().top + $(this).outerHeight();

                if (tableBottom - buttonBottom < (list.height() + 5)) {
                    var newTop = tableBottom - $(this).offset().top;
                    list.css('top',((tableBottom - buttonBottom) - (list.height() + 5)) +'px');
                }

                if (list.hasClass('open')) {
                    list.removeClass('open');
                    list.hide();
                } else {
                    $('.dropdown-menu').removeClass('open').hide();
                    list.addClass('open');
                    list.show();
                }
            })
        })
        $('body').off('click').on('click',function () {
            $('.dropdown-menu').each(function(){
                let is_open = $(this).hasClass('open')
                if (is_open) {
                    $(this).hide();
                    $(this).removeClass('open');
                }
            })
        })
    });
}

//图片展示
function photoView()
{
    $(function () {
        $('body').on('click', '.66buff_photo', function (e, value, row, index) {
            var Layer = layui.layer;
            var data = [];
            arr = $(this).parent().find("img");
            $.each(arr, function (index, value) {
                url = value.src;
                data.push({
                    src: url,
                    thumb: url
                });
            });
            Layer.photos({
                photos: {
                    "start": $(this).index(),
                    "data": data
                },
                shadeClose: true,
                closeBtn: 2,
                anim: 10 //0-6的选择，指定弹出图片动画类型，默认随机（请注意，3.0之前的版本用shift参数）
            });
        })
    });
}

function createElement(text)
{
    var isRTL = document.documentElement.getAttribute('dir') === 'rtl';
    var element = document.createElement('textarea');
    // 防止在ios中产生缩放效果
    element.style.fontSize = '12pt';
    // 重置盒模型
    element.style.border = '0';
    element.style.padding = '0';
    element.style.margin = '0';
    // 将元素移到屏幕外
    element.style.position = 'absolute';
    element.style[isRTL ? 'right' : 'left'] = '-9999px';
    // 移动元素到页面底部
    let yPosition = window.pageYOffset || document.documentElement.scrollTop;
    element.style.top = `${yPosition}px`;
    //设置元素只读
    element.setAttribute('readonly', '');
    element.value = text;
    document.body.appendChild(element);
    return element;
}

function copyText(text)
{
    var element = createElement(text);
    element.select();
    element.setSelectionRange(0, element.value.length);
    document.execCommand('copy');
    element.remove();
    layer.msg("已复制到剪切板");
}

//表格分页悬浮
function tablePageFloat()
{
    let screenHeight = window.innerHeight-43;
    let layuiTablePage = document.querySelector(".layui-table-page");
    layuiTablePage.style.position = "fixed";
    layuiTablePage.style.backgroundColor = "#fff";
    layuiTablePage.style.top = screenHeight + "px";

    $(window).scroll(function() {
        // 窗口高度
        var windowHeight = $(this).height();
        // 滚动高度
        var scrollTop = $(this).scrollTop();
        // 文档高度
        var documentHeight = $(document).height();
        if (scrollTop + windowHeight + 43 >= documentHeight) {
            layuiTablePage.style.position = "";
            layuiTablePage.style.backgroundColor = "";
            layuiTablePage.style.top = "";
        } else {
            layuiTablePage.style.position = "fixed";
            layuiTablePage.style.backgroundColor = "#fff";
            layuiTablePage.style.top = screenHeight + "px";
        }
    })
}

/**
 * 饰品颜色映射（全局统一维护，色值对齐 CSGO 官方稀有度配色）
 * key=颜色值，name=颜色名称，hex=颜色十六进制
 * textHex=文字显示色（可选，缺省用 hex）；白色等浅色在白色背景下文字不清，用较深颜色回退
 */
var goodsColorMap = {
    1: {name: '金色', hex: '#E4AE39'},   // Contraband 违禁金
    2: {name: '红色', hex: '#EB4B4B'},   // Covert 隐秘
    3: {name: '紫色', hex: '#8847FF'},   // Restricted 受限
    4: {name: '蓝色', hex: '#4B69FF'},   // Mil-Spec 军规
    5: {name: '白色', hex: '#B0C3D9', textHex: '#6E8299'}   // Consumer Grade 消费级
};

/**
 * 饰品颜色文本渲染（全局统一维护）
 * 前置一个带边框的色块，兼容白色等浅色在白色背景下不可见的问题
 * @param {number|string} color 颜色值
 * @param {string} colorStr 颜色文本
 * @returns {string} HTML
 */
function goodsColorHtml(color, colorStr) {
    var item = goodsColorMap[color];
    if (!item) {
        return '<span>' + (colorStr || '') + '</span>';
    }
    var textHex = item.textHex || item.hex;
    var swatch = '<span style="display:inline-block;width:10px;height:10px;border-radius:2px;'
        + 'background-color:' + item.hex + ';border:1px solid #ccc;vertical-align:middle;margin-right:4px;"></span>';
    return swatch + '<span style="color:' + textHex + ';vertical-align:middle;">' + (colorStr || '') + '</span>';
}

/**
 * 生成饰品颜色下拉框 <option> 列表（全局统一维护）
 * @param {number|string} selected 当前选中的颜色值
 * @returns {string} options HTML
 */
function goodsColorOptions(selected) {
    var html = '';
    for (var key in goodsColorMap) {
        var item = goodsColorMap[key];
        var textHex = item.textHex || item.hex;
        html += '<option style="color:' + textHex + '" value="' + key + '"'
            + (selected == key ? ' selected' : '') + '>' + item.name + '</option>';
    }
    return html;
}

function layuiTableSortReload(table, tableId)
{
    table.on('sort('+ tableId +')', function(obj) {
        var where = $('.layui-form').parent().serializeArray();
        var data = {};
        $(where).each(function(index, obj){
            if (obj.value !== '') {
                data[obj.name] = obj.value;
            }
        });
        data['order']= obj.type;
        data['field']= obj.field;
        table.reload(tableId, {
            initSort: obj,
            page: {
                curr: 1 //重新从第 1 页开始
            },
            where:data
        }, true);
    });
}
