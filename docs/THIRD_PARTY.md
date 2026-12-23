# Third-party code

| Package | Version | License | Used for |
| --- | --- | --- | --- |
| codeigniter4/framework | 4.6.5 | MIT | Framework |
| cweagans/composer-patches | 2.0.0 | BSD-3-Clause | Applies the security fixes |
| phpunit/phpunit | 10.5.67 | BSD-3-Clause | Tests only |

`composer.lock` lists the packages these need.

The files in `app`, `public`, `writable` and `spark` started as copies from CodeIgniter 4.6.5. The patches adapt changes from CodeIgniter 4.7. Both are under this license:

    The MIT License (MIT)
    
    Copyright (c) 2014-2019 British Columbia Institute of Technology
    Copyright (c) 2019-present CodeIgniter Foundation
    
    Permission is hereby granted, free of charge, to any person obtaining a copy
    of this software and associated documentation files (the "Software"), to deal
    in the Software without restriction, including without limitation the rights
    to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
    copies of the Software, and to permit persons to whom the Software is
    furnished to do so, subject to the following conditions:
    
    The above copyright notice and this permission notice shall be included in
    all copies or substantial portions of the Software.
    
    THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
    IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
    FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
    AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
    LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
    OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
    THE SOFTWARE.
